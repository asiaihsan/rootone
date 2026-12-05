<?php

namespace Tests\Feature;

use App\Models\DesignSystem;
use App\Models\Token;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DarkModeTest extends TestCase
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
    }

    private function make(string $name, string $value, ?string $dark_value = null, string $type = 'color'): Token
    {
        $id = $this->postJson("$this->url/tokens", array_filter(compact('name', 'type', 'value', 'dark_value')))
            ->assertCreated()
            ->json('data.id');

        return Token::find($id);
    }

    public function test_dark_value_is_saved_and_checked_like_value(): void
    {
        $this->postJson("$this->url/tokens", ['name' => 'bg', 'type' => 'color', 'value' => '#FFFFFF', 'dark_value' => '#111827'])
            ->assertCreated()
            ->assertJsonPath('data.dark_value', '#111827');

        $this->postJson("$this->url/tokens", ['name' => 'x', 'type' => 'color', 'value' => '#FFF', 'dark_value' => 'black'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('dark_value');

        $tokens = [['name' => 'gap', 'type' => 'spacing', 'value' => '8px', 'dark_value' => '#000']];
        $this->postJson("$this->url/tokens/import", compact('tokens'))->assertOnlyJsonValidationErrors('tokens.0.dark_value');
    }

    public function test_updating_keeps_or_changes_the_dark_value(): void
    {
        $bg = $this->make('bg', '#FFFFFF', '#111827');

        $this->patchJson("$this->url/tokens/$bg->id", ['value' => '#FAFAFA'])->assertJsonPath('data.dark_value', '#111827');
        $this->patchJson("$this->url/tokens/$bg->id", ['type' => 'spacing', 'value' => '8px'])->assertOnlyJsonValidationErrors('dark_value');
        $this->patchJson("$this->url/tokens/$bg->id", ['dark_value' => null])->assertJsonPath('data.dark_value', null);
    }

    public function test_an_alias_takes_the_dark_value_of_its_target(): void
    {
        $bg = $this->make('bg', '#FFFFFF', '#111827');
        $card = $this->make('card-bg', '{bg}');

        $this->getJson("$this->url/tokens/$card->id")->assertJsonPath('data.dark_value', '#111827');

        // It follows changes...
        $this->patchJson("$this->url/tokens/$bg->id", ['dark_value' => '#000000']);
        $this->assertSame('#000000', $card->fresh()->dark_value);

        // ...and can't have its own.
        $this->patchJson("$this->url/tokens/$card->id", ['dark_value' => '#222222'])->assertOnlyJsonValidationErrors('dark_value');

        // A token with a dark value can become an alias: it then uses the target's dark value.
        $other = $this->make('other', '#123456', '#654321');
        $this->patchJson("$this->url/tokens/$other->id", ['value' => '{bg}'])->assertJsonPath('data.dark_value', '#000000');
    }

    public function test_contrast_pairs_also_check_dark_mode(): void
    {
        $text = $this->make('text', '#000000', '#F9FAFB')->id;
        $bg = $this->make('bg', '#FFFFFF', '#111827')->id;
        $gray = $this->make('gray', '#333333', '#1F2937')->id; // fine on white, unreadable on dark gray

        $this->postJson("$this->url/contrast-pairs", ['foreground_token_id' => $text, 'background_token_id' => $bg])
            ->assertCreated()
            ->assertJsonPath('data.level', 'AAA')
            ->assertJsonPath('data.dark_level', 'AAA');

        $this->postJson("$this->url/contrast-pairs", ['foreground_token_id' => $gray, 'background_token_id' => $bg])
            ->assertUnprocessable()
            ->assertJsonPath('errors.contrast.0', fn ($message) => str_starts_with($message, 'In dark mode'));

        // The dark text becomes almost as dark as the background: the audit counts the pair as failed.
        $this->patchJson("$this->url/tokens/$text", ['dark_value' => '#1F2937']);
        $this->getJson("$this->url/audit")
            ->assertJson(['data' => ['passed' => 0, 'failed' => 1]])
            ->assertJsonPath('data.pairs.0.level', 'AAA') // light mode is still fine
            ->assertJsonPath('data.pairs.0.dark_level', 'fail');
    }

    public function test_pairs_without_dark_values_have_no_dark_result(): void
    {
        $text = $this->make('text', '#000000')->id;
        $bg = $this->make('bg', '#FFFFFF')->id;

        $this->postJson("$this->url/contrast-pairs", ['foreground_token_id' => $text, 'background_token_id' => $bg])
            ->assertJsonPath('data.dark_ratio', null);
    }

    public function test_css_export_has_dark_blocks(): void
    {
        $this->make('bg', '#FFFFFF', '#111827');
        $this->make('card-bg', '{bg}');
        $this->make('brand', '#2563EB');
        $this->postJson("$this->url/versions")->assertCreated();

        $this->assertSame(<<<'CSS'
            :root {
              --bg: #FFFFFF;
              --brand: #2563EB;
              --card-bg: var(--bg);
            }

            @media (prefers-color-scheme: dark) {
              :root:not([data-theme="light"]) {
                --bg: #111827;
              }
            }

            [data-theme="dark"] {
              --bg: #111827;
            }

            CSS, $this->get("$this->url/export")->getContent());
    }

    public function test_css_without_dark_values_has_no_dark_blocks(): void
    {
        $this->make('brand', '#2563EB');
        $this->postJson("$this->url/versions")->assertCreated();

        $this->get("$this->url/export")->assertDontSee('dark');
    }

    public function test_json_export_has_light_and_dark(): void
    {
        $this->make('bg', '#FFFFFF', '#111827');
        $this->make('card-bg', '{bg}');
        $this->make('brand', '#2563EB');
        $this->make('title', '600 32px/40px "Inter"', '700 32px/40px "Inter"', 'typography');
        $this->postJson("$this->url/versions")->assertCreated();

        $this->get("$this->url/export?format=json")->assertExactJson([
            'bg' => ['light' => '#FFFFFF', 'dark' => '#111827'],
            'card-bg' => ['light' => '#FFFFFF', 'dark' => '#111827'],
            'brand' => '#2563EB',
            'title' => [
                'light' => ['fontFamily' => 'Inter', 'fontWeight' => 600, 'fontSize' => '32px', 'lineHeight' => '40px'],
                'dark' => ['fontFamily' => 'Inter', 'fontWeight' => 700, 'fontSize' => '32px', 'lineHeight' => '40px'],
            ],
        ]);
    }
}
