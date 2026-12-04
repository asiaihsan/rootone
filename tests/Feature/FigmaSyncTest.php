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

        $this->postJson($this->url)->assertOk()->assertExactJson(['data' => ['created' => 2, 'updated' => 0, 'unchanged' => 0]]);
        $this->assertDatabaseHas('tokens', ['name' => 'brand-primary-500', 'value' => '#FF0000', 'group' => 'brand', 'source' => 'figma']);
        $this->assertDatabaseHas('tokens', ['name' => 'accent', 'value' => '#0080FF']);

        // Someone changes a color by hand: the next sync puts the Figma value back.
        $this->system->tokens()->firstWhere('name', 'accent')->update(['value' => '#000000']);
        $this->postJson($this->url)->assertExactJson(['data' => ['created' => 0, 'updated' => 1, 'unchanged' => 1]]);

        Http::assertSent(fn ($request) => $request->hasHeader('X-Figma-Token', 'secret'));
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
