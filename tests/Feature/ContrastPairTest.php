<?php

namespace Tests\Feature;

use App\Models\DesignSystem;
use App\Models\Token;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContrastPairTest extends TestCase
{
    use RefreshDatabase;

    public function test_pairs_are_checked_saved_and_recalculated(): void
    {
        $system = DesignSystem::factory()->create();
        $this->actingAs($system->users()->first());
        $url = "/api/v1/systems/$system->slug";

        $color = fn (string $value) => Token::factory()->for($system)->create(['value' => $value])->id;
        $white = $color('#FFFFFF');
        $black = $color('#000000');
        $pair = fn (int $text) => ['foreground_token_id' => $text, 'background_token_id' => $white];

        $this->postJson("$url/contrast-pairs", $pair($black))->assertCreated()->assertJsonPath('warning', null);
        $this->postJson("$url/contrast-pairs", $pair($color('#888888')))->assertCreated()->assertJsonPath('data.level', 'AA-large');
        $this->postJson("$url/contrast-pairs", $pair($color('#DDDDDD')))->assertUnprocessable();

        $this->getJson("$url/audit")->assertJson(['data' => ['passed' => 1, 'warnings' => 1, 'failed' => 0]]);

        // Black becomes almost white: its pair must now fail.
        $this->patchJson("$url/tokens/$black", ['value' => '#EEEEEE'])->assertOk();
        $this->getJson("$url/audit")->assertJson(['data' => ['passed' => 0, 'warnings' => 1, 'failed' => 1]]);
    }
}
