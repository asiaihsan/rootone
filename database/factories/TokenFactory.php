<?php

namespace Database\Factories;

use App\Models\DesignSystem;
use App\Models\Token;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Token> */
class TokenFactory extends Factory
{
    public function definition(): array
    {
        return [
            'design_system_id' => DesignSystem::factory(),
            'name' => fake()->unique()->slug(2),
            'type' => 'color',
            'value' => strtoupper(fake()->hexColor()),
        ];
    }
}
