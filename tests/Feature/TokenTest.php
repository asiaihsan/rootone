<?php

namespace Tests\Feature;

use App\Models\DesignSystem;
use App\Models\Token;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TokenTest extends TestCase
{
    use RefreshDatabase;

    private DesignSystem $system;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();

        $this->system = DesignSystem::factory()->create();
        $this->url = "/api/v1/systems/{$this->system->slug}/tokens";
        $this->actingAs($this->system->users()->first());
    }

    #[DataProvider('badTokens')]
    public function test_bad_tokens_are_rejected(string $name, string $type, string $value, string $errorField): void
    {
        $this->postJson($this->url, compact('name', 'type', 'value'))
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($errorField);
    }

    public static function badTokens(): array
    {
        return [
            'not kebab-case' => ['Primary 500', 'color', '#FFF', 'name'],
            'unknown type' => ['a', 'shadow', '#FFF', 'type'],
            'color name' => ['a', 'color', 'blue', 'value'],
            'wrong hex length' => ['a', 'color', '#FFFF', 'value'],
            'spacing without unit' => ['a', 'spacing', '16', 'value'],
            'radius as color' => ['a', 'radius', '#FFF', 'value'],
            'breaks the css file' => ['a', 'typography', 'Arial; } body {', 'value'],
        ];
    }

    public function test_typography_accepts_a_font_list_and_a_font_shorthand(): void
    {
        foreach (['Inter, sans-serif', '600 32px/40px "Inter"', '400 16px "Open Sans"'] as $i => $value) {
            $this->postJson($this->url, ['name' => "font-$i", 'type' => 'typography', 'value' => $value])->assertCreated();
        }
    }

    public function test_names_are_unique_per_system(): void
    {
        Token::factory()->for($this->system)->create(['name' => 'white']);
        Token::factory()->create(['name' => 'black']); // in another system

        $this->postJson($this->url, ['name' => 'white', 'type' => 'color', 'value' => '#FFF'])->assertUnprocessable();
        $this->postJson($this->url, ['name' => 'black', 'type' => 'color', 'value' => '#000'])->assertCreated();
    }

    public function test_changing_only_the_type_still_checks_the_value(): void
    {
        $token = Token::factory()->for($this->system)->create();

        $this->patchJson("$this->url/$token->id", ['type' => 'spacing'])->assertUnprocessable();
    }

    public function test_import_is_all_or_nothing(): void
    {
        $good = ['name' => 'good', 'type' => 'color', 'value' => '#FFF'];
        $bad = ['name' => 'bad', 'type' => 'color', 'value' => 'nope'];

        $this->postJson("$this->url/import", ['tokens' => [$good, $bad]])->assertUnprocessable();
        $this->assertDatabaseCount('tokens', 0);

        $this->postJson("$this->url/import", ['tokens' => [$good]])->assertCreated();
        $this->assertDatabaseCount('tokens', 1);
    }

    public function test_the_list_can_be_filtered_and_searched(): void
    {
        Token::factory()->for($this->system)->create(['name' => 'primary']);
        Token::factory()->for($this->system)->create(['name' => 'gap', 'type' => 'spacing', 'value' => '8px']);

        $this->getJson("$this->url?filter[type]=spacing")->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'gap');
        $this->getJson("$this->url?search=prim")->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'primary');
        $this->getJson("$this->url?sort=-name")->assertJsonPath('data.0.name', 'primary');
    }
}
