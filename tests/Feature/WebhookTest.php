<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Jobs\SendWebhook;
use App\Models\DesignSystem;
use App\Models\Token;
use App\Models\Webhook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

// Http::fake() gives made-up answers, so these tests never call a real server.
class WebhookTest extends TestCase
{
    use RefreshDatabase;

    private DesignSystem $system;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->system = DesignSystem::factory()->create();
        $this->url = "/api/v1/systems/{$this->system->slug}";
        $this->actingAs($this->system->users()->first()); // the owner
    }

    private function hook(string $url = 'https://hooks.test/rootone', string $secret = 'a-very-long-secret-123'): Webhook
    {
        return $this->system->webhooks()->create(compact('url', 'secret'));
    }

    public function test_owners_can_manage_webhooks_and_see_the_secret_only_once(): void
    {
        $id = $this->postJson("$this->url/webhooks", ['url' => 'https://hooks.test/a'])
            ->assertCreated()
            ->assertJsonPath('data.url', 'https://hooks.test/a')
            ->assertJsonPath('data.last_delivery', null)
            ->assertJsonPath('secret', fn ($secret) => strlen($secret) === 40) // made by Rootone
            ->json('data.id');

        $this->getJson("$this->url/webhooks")->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.secret');
        $this->getJson("$this->url/webhooks/$id")->assertOk()->assertJsonMissingPath('secret');

        $this->patchJson("$this->url/webhooks/$id", ['url' => 'https://hooks.test/b'])
            ->assertJsonPath('data.url', 'https://hooks.test/b')
            ->assertJsonMissingPath('secret');
        $this->patchJson("$this->url/webhooks/$id", ['secret' => 'my-own-new-secret-456'])->assertJsonPath('secret', 'my-own-new-secret-456');

        $this->deleteJson("$this->url/webhooks/$id")->assertNoContent();
        $this->assertDatabaseCount('webhooks', 0);
    }

    public function test_the_secret_is_stored_encrypted(): void
    {
        $this->hook(secret: 'a-very-long-secret-123');

        $this->assertDatabaseMissing('webhooks', ['secret' => 'a-very-long-secret-123']);
    }

    public function test_bad_input_is_rejected(): void
    {
        $this->postJson("$this->url/webhooks", ['url' => 'ftp://hooks.test'])->assertOnlyJsonValidationErrors('url');
        $this->postJson("$this->url/webhooks", ['url' => 'not a url'])->assertOnlyJsonValidationErrors('url');
        $this->postJson("$this->url/webhooks", ['url' => 'https://hooks.test', 'secret' => 'short'])->assertOnlyJsonValidationErrors('secret');
    }

    public function test_only_owners_may_use_webhooks(): void
    {
        $webhook = $this->hook();

        foreach ([Role::Editor, Role::Viewer] as $role) {
            $this->actingAs($this->member($this->system, $role));
            $this->getJson("$this->url/webhooks")->assertForbidden();
            $this->postJson("$this->url/webhooks", ['url' => 'https://hooks.test'])->assertForbidden();
            $this->getJson("$this->url/webhooks/$webhook->id/deliveries")->assertForbidden();
        }
    }

    public function test_a_webhook_of_another_system_is_not_found(): void
    {
        $other = DesignSystem::factory()->create()->webhooks()->create(['url' => 'https://hooks.test', 'secret' => str_repeat('x', 16)]);

        $this->getJson("$this->url/webhooks/$other->id")->assertNotFound();
    }

    public function test_publishing_sends_a_signed_payload_with_the_changes(): void
    {
        Http::fake(['hooks.test/*' => Http::response('ok')]);
        $webhook = $this->hook();
        $primary = Token::factory()->for($this->system)->create(['name' => 'primary', 'value' => '#111111']);
        Token::factory()->for($this->system)->create(['name' => 'white', 'value' => '#FFFFFF']);

        $this->postJson("$this->url/versions", ['notes' => 'First'])->assertCreated();

        Http::assertSent(function (Request $request) {
            $body = $request->body();

            return $request->url() === 'https://hooks.test/rootone'
                // The receiver checks this: the same HMAC over the body, with the shared secret.
                && $request->header('X-Rootone-Signature')[0] === 'sha256='.hash_hmac('sha256', $body, 'a-very-long-secret-123')
                && $request->header('X-Rootone-Event')[0] === 'version.published'
                && $request['system']['slug'] === $this->system->slug
                && $request['version']['number'] === 1
                && $request['version']['notes'] === 'First'
                && $request['changes'] === ['added' => 2, 'removed' => 0, 'changed' => 0];
        });

        $this->getJson("$this->url/webhooks/$webhook->id/deliveries")
            ->assertJsonPath('data.0.status', 'success')
            ->assertJsonPath('data.0.attempts', 1)
            ->assertJsonPath('data.0.response_status', 200)
            ->assertJsonPath('data.0.version_number', 1);

        // The second version is compared with the first one.
        $primary->update(['value' => '#222222']);
        $this->postJson("$this->url/versions")->assertCreated();
        Http::assertSent(fn (Request $request) => $request['version']['number'] === 2
            && $request['changes'] === ['added' => 0, 'removed' => 0, 'changed' => 1]);
    }

    public function test_every_webhook_gets_its_own_queued_job(): void
    {
        Queue::fake();
        $this->hook('https://hooks.test/a');
        $this->hook('https://hooks.test/b');

        $this->postJson("$this->url/versions")->assertCreated(); // publishing does not wait for the webhooks

        Queue::assertPushed(SendWebhook::class, 2);
        $this->assertDatabaseCount('webhook_deliveries', 2);
        $this->assertDatabaseHas('webhook_deliveries', ['status' => 'pending', 'attempts' => 0]);
    }

    public function test_without_webhooks_nothing_is_queued(): void
    {
        Queue::fake();

        $this->postJson("$this->url/versions")->assertCreated();

        Queue::assertNothingPushed();
    }

    public function test_a_failed_delivery_is_retried_and_then_marked_failed(): void
    {
        Queue::fake(); // only create the delivery; we run the job ourselves below
        $webhook = $this->hook();
        $this->postJson("$this->url/versions")->assertCreated();
        $delivery = $webhook->deliveries()->first();

        $job = new SendWebhook($delivery);
        $this->assertSame(3, $job->tries);
        $this->assertSame([10, 60], $job->backoff);

        // The server has a problem: the job throws, so the queue will try again.
        Http::fake(['*' => Http::response('oops', 500)]);
        $this->assertThrows(fn () => $job->handle(), RuntimeException::class);
        $this->assertDatabaseHas('webhook_deliveries', ['id' => $delivery->id, 'status' => 'retrying', 'response_status' => 500]);

        // After the last try, Laravel calls failed().
        $job->failed(null);
        $this->getJson("$this->url/webhooks/$webhook->id/deliveries")
            ->assertJsonPath('data.0.status', 'failed')
            ->assertJsonPath('data.0.error', 'The server answered with status 500.');
    }

    public function test_a_server_that_cannot_be_reached_is_retried(): void
    {
        Queue::fake();
        $webhook = $this->hook();
        $this->postJson("$this->url/versions")->assertCreated();

        Http::fake(['*' => Http::failedConnection()]);
        $this->assertThrows(fn () => (new SendWebhook($webhook->deliveries()->first()))->handle(), RuntimeException::class);

        $this->assertStringStartsWith('Could not connect', $webhook->deliveries()->first()->error);
    }
}
