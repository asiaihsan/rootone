<?php

namespace Tests\Feature;

use App\Models\DesignSystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// Http::fake() gives made-up answers, so these tests never contact the real Figma.
class FigmaSyncTest extends TestCase
{
    use RefreshDatabase;

    private DesignSystem $system;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->system = DesignSystem::factory()->create(['figma_file_key' => 'abc', 'figma_token' => 'secret']);
        $this->url = "/api/v1/systems/{$this->system->slug}/figma/sync";
        $this->actingAs($this->system->users()->first());
    }

    public function test_color_styles_become_tokens(): void
    {
        $solid = fn (float $r, float $g, float $b) => ['document' => ['fills' => [['type' => 'SOLID', 'color' => compact('r', 'g', 'b')]]]];

        Http::fake([
            'api.figma.com/v1/files/abc/nodes*' => Http::response(['nodes' => [
                '1:1' => $solid(1, 0, 0),
                '1:2' => $solid(0, 0.5, 1),
                '1:3' => ['document' => ['fills' => [['type' => 'GRADIENT_LINEAR']]]],
            ]]),
            'api.figma.com/v1/files/abc' => Http::response(['styles' => [
                '1:1' => ['name' => 'Brand/Primary 500', 'styleType' => 'FILL'],
                '1:2' => ['name' => 'Accent', 'styleType' => 'FILL'],
                '1:3' => ['name' => 'Sunset', 'styleType' => 'FILL'],
                '1:4' => ['name' => 'Heading', 'styleType' => 'TEXT'],
            ]]),
        ]);

        $this->postJson($this->url)->assertOk()->assertExactJson(['data' => [
            'colors' => ['created' => 2, 'updated' => 0, 'unchanged' => 0],
            'typography' => ['created' => 0, 'updated' => 0, 'unchanged' => 0], // "Heading" has no node, so it is skipped
        ]]);
        $this->assertDatabaseHas('tokens', ['name' => 'brand-primary-500', 'value' => '#FF0000', 'group' => 'brand', 'source' => 'figma']);
        $this->assertDatabaseHas('tokens', ['name' => 'accent', 'value' => '#0080FF']);

        // Someone changes a color by hand: the next sync puts the Figma value back.
        $this->system->tokens()->firstWhere('name', 'accent')->update(['value' => '#000000']);
        $this->postJson($this->url)->assertJsonPath('data.colors', ['created' => 0, 'updated' => 1, 'unchanged' => 1]);

        Http::assertSent(fn ($request) => $request->hasHeader('X-Figma-Token', 'secret'));
    }

    public function test_text_styles_become_typography_tokens(): void
    {
        $text = fn (string $fontFamily, int $fontWeight, float $fontSize, ?float $lineHeightPx) => ['document' => [
            'style' => array_filter(compact('fontFamily', 'fontWeight', 'fontSize', 'lineHeightPx')),
        ]];

        Http::fake([
            'api.figma.com/v1/files/abc/nodes*' => Http::response(['nodes' => [
                '2:1' => $text('Inter', 600, 32, 40),
                '2:2' => $text('Open Sans', 400, 16, 22.400001), // Figma often sends long decimals
                '2:3' => $text('Inter', 400, 14, null),         // no line height
                '2:4' => ['document' => ['fills' => [['type' => 'SOLID', 'color' => ['r' => 0, 'g' => 0, 'b' => 0]]]]],
            ]]),
            'api.figma.com/v1/files/abc' => Http::response(['styles' => [
                '2:1' => ['name' => 'Heading/H1', 'styleType' => 'TEXT'],
                '2:2' => ['name' => 'Body/Regular', 'styleType' => 'TEXT'],
                '2:3' => ['name' => 'Caption', 'styleType' => 'TEXT'],
                '2:4' => ['name' => 'Text/Black', 'styleType' => 'FILL'],
                '2:5' => ['name' => 'Shadow', 'styleType' => 'EFFECT'], // not imported, and not even fetched
            ]]),
        ]);

        $this->postJson($this->url)->assertOk()->assertExactJson(['data' => [
            'colors' => ['created' => 1, 'updated' => 0, 'unchanged' => 0],
            'typography' => ['created' => 3, 'updated' => 0, 'unchanged' => 0],
        ]]);

        $this->assertDatabaseHas('tokens', ['name' => 'heading-h1', 'type' => 'typography', 'value' => '600 32px/40px "Inter"', 'group' => 'heading', 'source' => 'figma']);
        $this->assertDatabaseHas('tokens', ['name' => 'body-regular', 'value' => '400 16px/22.4px "Open Sans"']);
        $this->assertDatabaseHas('tokens', ['name' => 'caption', 'value' => '400 14px "Inter"', 'group' => null]);
        $this->assertDatabaseHas('tokens', ['name' => 'text-black', 'type' => 'color', 'value' => '#000000']);

        // Only the color and text styles are asked for, not the whole list.
        Http::assertSent(fn ($request) => str_contains($request->url(), '/nodes') && $request['ids'] === '2:1,2:2,2:3,2:4');

        // Nothing changed in Figma, so the second sync changes nothing.
        $this->postJson($this->url)->assertExactJson(['data' => [
            'colors' => ['created' => 0, 'updated' => 0, 'unchanged' => 1],
            'typography' => ['created' => 0, 'updated' => 0, 'unchanged' => 3],
        ]]);
    }

    public function test_a_color_and_a_text_style_with_the_same_name_make_one_token(): void
    {
        Http::fake([
            'api.figma.com/v1/files/abc/nodes*' => Http::response(['nodes' => [
                '3:1' => ['document' => ['fills' => [['type' => 'SOLID', 'color' => ['r' => 1, 'g' => 1, 'b' => 1]]]]],
                '3:2' => ['document' => ['style' => ['fontFamily' => 'Inter', 'fontWeight' => 700, 'fontSize' => 20]]],
            ]]),
            'api.figma.com/v1/files/abc' => Http::response(['styles' => [
                '3:1' => ['name' => 'Title', 'styleType' => 'FILL'],
                '3:2' => ['name' => 'Title', 'styleType' => 'TEXT'],
            ]]),
        ]);

        $this->postJson($this->url)->assertOk();
        $this->postJson($this->url)->assertJsonPath('data.colors.unchanged', 1); // no switching back and forth

        $this->assertSame(1, $this->system->tokens()->where('name', 'title')->count());
    }

    #[DataProvider('figmaErrors')]
    public function test_figma_errors_are_clear(int $figmaStatus, int $ourStatus): void
    {
        Http::fake(['*' => Http::response([], $figmaStatus)]);

        $this->postJson($this->url)->assertStatus($ourStatus);
    }

    public static function figmaErrors(): array
    {
        return ['bad token' => [403, 422], 'unknown file' => [404, 422], 'figma is down' => [500, 502]];
    }

    public function test_no_connection_gives_502(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->postJson($this->url)->assertStatus(502);
    }

    public function test_figma_settings_are_required(): void
    {
        $this->system->update(['figma_token' => null]);

        $this->postJson($this->url)->assertUnprocessable();
    }
}
