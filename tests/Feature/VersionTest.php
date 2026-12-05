<?php

namespace Tests\Feature;

use App\Models\DesignSystem;
use App\Models\Token;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class VersionTest extends TestCase
{
    use RefreshDatabase;

    private DesignSystem $system;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();

        $this->system = DesignSystem::factory()->create();
        $this->url = "/api/v1/systems/{$this->system->slug}";
        $this->actingAs($this->system->users()->first());
        $this->token('primary', '#111111');
    }

    private function token(string $name, string $value): Token
    {
        return Token::factory()->for($this->system)->create(compact('name', 'value'));
    }

    private function publish(): void
    {
        $this->postJson("$this->url/versions", ['notes' => 'Test'])->assertCreated();
    }

    public function test_diff_shows_added_removed_and_changed_tokens(): void
    {
        $old = $this->token('old', '#222222');
        $this->token('same', '#333333');
        $this->publish();

        $old->delete();
        $this->token('new', '#444444');
        $this->system->tokens()->firstWhere('name', 'primary')->update(['value' => '#555555']);
        $this->publish();

        $this->getJson("$this->url/versions/2/diff?from=1")
            ->assertOk()
            ->assertJsonCount(1, 'data.added')->assertJsonPath('data.added.0.name', 'new')
            ->assertJsonCount(1, 'data.removed')->assertJsonPath('data.removed.0.name', 'old')
            ->assertJsonCount(1, 'data.changed')
            ->assertJsonPath('data.changed.0.from.value', '#111111')
            ->assertJsonPath('data.changed.0.to.value', '#555555');
    }

    public function test_versions_are_listed_and_shown(): void
    {
        $this->publish();
        $this->publish();

        $this->getJson("$this->url/versions")->assertJsonPath('data.0.number', 2)->assertJsonMissingPath('data.0.tokens');
        $this->getJson("$this->url/versions/1")->assertJsonPath('data.tokens.0.name', 'primary');
        $this->getJson("$this->url/versions/9")->assertNotFound();
    }

    public function test_versions_cannot_be_changed(): void
    {
        $this->publish();

        $this->expectException(LogicException::class);
        $this->system->versions()->first()->update(['notes' => 'Changed']);
    }

    public function test_export_gives_css_and_json(): void
    {
        $this->publish();

        $css = $this->get("$this->url/export")->assertOk();
        $this->assertSame(":root {\n  --primary: #111111;\n}\n", $css->getContent());
        $this->assertStringStartsWith('text/css', $css->headers->get('Content-Type'));

        $this->get("$this->url/export?format=json")->assertExactJson(['primary' => '#111111']);
    }

    public function test_font_shorthand_is_split_in_json_but_not_in_css(): void
    {
        Token::factory()->for($this->system)->create(['name' => 'heading-h1', 'type' => 'typography', 'value' => '600 32px/40px "Inter"']);
        Token::factory()->for($this->system)->create(['name' => 'font-body', 'type' => 'typography', 'value' => 'Inter, sans-serif']);
        $this->publish();

        $this->get("$this->url/export")->assertSee('--heading-h1: 600 32px/40px "Inter";', escape: false);

        $this->get("$this->url/export?format=json")->assertExactJson([
            'primary' => '#111111',
            'font-body' => 'Inter, sans-serif', // an old value stays as it is
            'heading-h1' => ['fontFamily' => 'Inter', 'fontWeight' => 600, 'fontSize' => '32px', 'lineHeight' => '40px'],
        ]);
    }

    public function test_export_is_fresh_after_publishing_and_old_versions_stay_the_same(): void
    {
        $this->publish();
        $this->get("$this->url/export")->assertSee('#111111');

        $this->system->tokens()->first()->update(['value' => '#999999']);
        $this->get("$this->url/export")->assertSee('#111111'); // not published yet

        $this->publish();
        $this->get("$this->url/export")->assertSee('#999999');
        $this->get("$this->url/export?version=1")->assertSee('#111111');
    }

    public function test_export_without_versions_is_not_found(): void
    {
        $this->get("$this->url/export")->assertNotFound();
    }

    public function test_guests_can_only_export_public_systems(): void
    {
        $this->publish();
        $this->app['auth']->forgetGuards(); // log out

        $this->get("$this->url/export")->assertUnauthorized();

        $this->system->update(['is_public' => true]);

        $this->get("$this->url/export")->assertOk();
        $this->get("$this->url/versions")->assertOk();
        $this->get("$this->url/tokens")->assertUnauthorized(); // unpublished tokens stay private
    }
}
