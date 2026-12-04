<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\DesignSystem;
use App\Models\Token;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    private DesignSystem $system;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();

        $this->system = DesignSystem::factory()->create();
        $this->url = "/api/v1/systems/{$this->system->slug}";
    }

    public function test_outsiders_cannot_read_a_system(): void
    {
        $this->actingAs(User::factory()->create());

        $this->getJson($this->url)->assertForbidden();
        $this->getJson("$this->url/tokens")->assertForbidden();
        $this->getJson("$this->url/versions")->assertForbidden();
    }

    public function test_viewers_can_read_but_not_write(): void
    {
        $token = Token::factory()->for($this->system)->create();
        $this->actingAs($this->member($this->system, Role::Viewer));

        $this->getJson("$this->url/tokens")->assertOk();
        $this->postJson("$this->url/tokens")->assertForbidden();
        $this->postJson("$this->url/tokens/import")->assertForbidden();
        $this->patchJson("$this->url/tokens/$token->id")->assertForbidden();
        $this->deleteJson("$this->url/tokens/$token->id")->assertForbidden();
        $this->postJson("$this->url/contrast-pairs")->assertForbidden();
        $this->postJson("$this->url/figma/sync")->assertForbidden();
    }

    public function test_editors_can_write_tokens_but_not_do_owner_things(): void
    {
        $this->actingAs($this->member($this->system, Role::Editor));

        $this->postJson("$this->url/tokens", ['name' => 'white', 'type' => 'color', 'value' => '#FFF'])->assertCreated();
        $this->patchJson($this->url, ['name' => 'New'])->assertForbidden();
        $this->deleteJson($this->url)->assertForbidden();
        $this->postJson("$this->url/members")->assertForbidden();
        $this->postJson("$this->url/versions")->assertForbidden();
    }

    public function test_owners_can_manage_members(): void
    {
        $this->actingAs($this->member($this->system, Role::Owner));
        $user = User::factory()->create();

        $this->postJson("$this->url/members", ['email' => $user->email, 'role' => 'viewer'])->assertCreated();
        $this->patchJson("$this->url/members/$user->id", ['role' => 'editor'])->assertOk()->assertJsonPath('data.role', 'editor');
        $this->deleteJson("$this->url/members/$user->id")->assertNoContent();
    }

    public function test_the_last_owner_cannot_leave(): void
    {
        $owner = $this->system->users()->first();
        $this->actingAs($owner);

        $this->patchJson("$this->url/members/$owner->id", ['role' => 'viewer'])->assertUnprocessable();
        $this->deleteJson("$this->url/members/$owner->id")->assertUnprocessable();
    }
}
