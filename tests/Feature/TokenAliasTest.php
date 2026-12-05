<?php

namespace Tests\Feature;

use App\Models\DesignSystem;
use App\Models\Token;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TokenAliasTest extends TestCase
{
    use RefreshDatabase;

    private DesignSystem $system;

    private string $url;

    private Token $primary;

    protected function setUp(): void
    {
        parent::setUp();

        $this->system = DesignSystem::factory()->create();
        $this->url = "/api/v1/systems/{$this->system->slug}";
        $this->actingAs($this->system->users()->first());
        $this->primary = $this->make('primary-500', '#1E3A5F');
    }

    // Creates a token through the API, so the alias is checked and resolved like for a real user.
    private function make(string $name, string $value, string $type = 'color'): Token
    {
        $id = $this->postJson("$this->url/tokens", compact('name', 'type', 'value'))->assertCreated()->json('data.id');

        return Token::find($id);
    }

    public function test_an_alias_shows_its_target_and_the_resolved_value(): void
    {
        $this->postJson("$this->url/tokens", ['name' => 'button-bg', 'type' => 'color', 'value' => '{primary-500}'])
            ->assertCreated()
            ->assertJsonPath('data.value', '#1E3A5F')
            ->assertJsonPath('data.alias_of', 'primary-500');

        $this->getJson("$this->url/tokens?search=button")->assertJsonPath('data.0.alias_of', 'primary-500');
        $this->getJson("$this->url/tokens/{$this->primary->id}")->assertJsonPath('data.alias_of', null);
    }

    public function test_bad_aliases_are_rejected(): void
    {
        $other = DesignSystem::factory()->create();
        Token::factory()->for($other)->create(['name' => 'elsewhere']);

        $cases = [
            ['type' => 'color', 'value' => '{missing}'],      // no such token
            ['type' => 'color', 'value' => '{elsewhere}'],    // in another system
            ['type' => 'spacing', 'value' => '{primary-500}'], // a color can't be a spacing
        ];

        foreach ($cases as $case) {
            $this->postJson("$this->url/tokens", ['name' => 'x', ...$case])
                ->assertUnprocessable()
                ->assertOnlyJsonValidationErrors('value');
        }
    }

    public function test_loops_are_rejected(): void
    {
        $this->make('a', '#000000');
        $b = $this->make('b', '{a}');
        $a = $this->system->tokens()->firstWhere('name', 'a');

        $this->patchJson("$this->url/tokens/$a->id", ['value' => '{b}'])            // a -> b -> a
            ->assertUnprocessable()
            ->assertJsonPath('errors.value.0', 'This makes a loop: b already refers to a.');
        $this->patchJson("$this->url/tokens/$b->id", ['value' => '{b}'])->assertUnprocessable(); // b -> b
    }

    public function test_a_new_value_flows_through_a_chain_of_aliases(): void
    {
        $this->make('button-bg', '{primary-500}');
        $hover = $this->make('button-hover', '{button-bg}'); // an alias of an alias

        $this->patchJson("$this->url/tokens/{$this->primary->id}", ['value' => '#FF0000'])->assertOk();

        $this->assertSame('#FF0000', $hover->fresh()->value);
    }

    public function test_contrast_follows_the_alias(): void
    {
        $text = $this->make('text', '{primary-500}');
        $white = $this->make('white', '#FFFFFF');
        $this->postJson("$this->url/contrast-pairs", ['foreground_token_id' => $text->id, 'background_token_id' => $white->id])->assertCreated();

        $this->patchJson("$this->url/tokens/{$this->primary->id}", ['value' => '#FFFFFF']);

        $this->assertEquals(1, $this->system->contrastPairs()->first()->ratio);
    }

    public function test_editing_an_alias(): void
    {
        $alias = $this->make('button-bg', '{primary-500}');

        // Changing only the description keeps it an alias.
        $this->patchJson("$this->url/tokens/$alias->id", ['description' => 'Buttons'])->assertJsonPath('data.alias_of', 'primary-500');

        // Changing the type alone is refused: it still refers to a color.
        $this->patchJson("$this->url/tokens/$alias->id", ['type' => 'spacing'])->assertUnprocessable();

        // A normal value makes it a normal token again.
        $this->patchJson("$this->url/tokens/$alias->id", ['value' => '#123456'])
            ->assertJsonPath('data.alias_of', null)
            ->assertJsonPath('data.value', '#123456');
    }

    public function test_a_token_with_aliases_cannot_be_deleted(): void
    {
        $alias = $this->make('button-bg', '{primary-500}');

        $this->deleteJson("$this->url/tokens/{$this->primary->id}")
            ->assertUnprocessable()
            ->assertJsonPath('errors.token.0', 'These tokens refer to primary-500: button-bg. Change or delete them first.');

        $this->deleteJson("$this->url/tokens/$alias->id")->assertNoContent();
        $this->deleteJson("$this->url/tokens/{$this->primary->id}")->assertNoContent();
    }

    public function test_import_can_refer_to_tokens_earlier_in_the_list(): void
    {
        $tokens = [
            ['name' => 'blue', 'type' => 'color', 'value' => '#0000FF'],
            ['name' => 'link', 'type' => 'color', 'value' => '{blue}'],
        ];
        $this->postJson("$this->url/tokens/import", compact('tokens'))->assertCreated()->assertJsonPath('data.1.value', '#0000FF');

        // Referring to a token later in the list is refused.
        $tokens = [
            ['name' => 'visited', 'type' => 'color', 'value' => '{purple}'],
            ['name' => 'purple', 'type' => 'color', 'value' => '#800080'],
        ];
        $this->postJson("$this->url/tokens/import", compact('tokens'))->assertUnprocessable()->assertOnlyJsonValidationErrors('tokens.0.value');
    }

    public function test_exports_resolve_aliases(): void
    {
        $this->make('button-bg', '{primary-500}');
        $this->postJson("$this->url/versions")->assertCreated();

        $this->get("$this->url/export")->assertSee('--button-bg: var(--primary-500);', escape: false);
        $this->get("$this->url/export?format=json")->assertExactJson(['button-bg' => '#1E3A5F', 'primary-500' => '#1E3A5F']);
    }

    public function test_the_diff_only_shows_tokens_that_really_changed(): void
    {
        $this->postJson("$this->url/versions")->assertCreated();
        $this->make('button-bg', '{primary-500}');
        $this->postJson("$this->url/versions")->assertCreated();

        $this->getJson("$this->url/versions/2/diff?from=1")
            ->assertJsonPath('data.added.0.alias_of', 'primary-500')
            ->assertJsonCount(0, 'data.changed'); // primary-500 itself did not change
    }
}
