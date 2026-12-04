<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\DesignSystem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DesignSystem> */
class DesignSystemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'slug' => fake()->unique()->slug(3),
            'owner_id' => User::factory(),
        ];
    }

    // Like in the real app, the creator becomes an owner.
    public function configure(): static
    {
        return $this->afterCreating(
            fn (DesignSystem $system) => $system->users()->attach($system->owner_id, ['role' => Role::Owner->value])
        );
    }
}
