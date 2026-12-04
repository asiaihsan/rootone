<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\DesignSystem;
use App\Models\User;
use App\Services\ContrastCalculator;
use App\Services\VersionPublisher;
use Illuminate\Database\Seeder;

// Fills the database with demo data. Run it with: php artisan migrate:fresh --seed
class DatabaseSeeder extends Seeder
{
    public function run(VersionPublisher $publisher, ContrastCalculator $calculator): void
    {
        // Three users, one for each role. The password is "password".
        $users = [];
        foreach (Role::cases() as $role) {
            $users[$role->value] = User::create([
                'name' => 'Demo '.ucfirst($role->value),
                'email' => "{$role->value}@example.com",
                'password' => 'password',
            ]);
        }

        $system = DesignSystem::create([
            'name' => 'Rootone Demo',
            'slug' => 'rootone-demo',
            'description' => 'A public example design system.',
            'is_public' => true,
            'owner_id' => $users['owner']->id,
        ]);

        foreach ($users as $role => $user) {
            $system->users()->attach($user, ['role' => $role]);
        }

        $system->tokens()->createMany([
            ['name' => 'primary-500', 'type' => 'color', 'value' => '#2563EB', 'group' => 'brand', 'description' => 'Main brand color'],
            ['name' => 'primary-700', 'type' => 'color', 'value' => '#1D4ED8', 'group' => 'brand'],
            ['name' => 'white', 'type' => 'color', 'value' => '#FFFFFF', 'group' => 'neutral'],
            ['name' => 'gray-500', 'type' => 'color', 'value' => '#808080', 'group' => 'neutral'],
            ['name' => 'gray-900', 'type' => 'color', 'value' => '#111827', 'group' => 'neutral'],
            ['name' => 'spacing-sm', 'type' => 'spacing', 'value' => '8px'],
            ['name' => 'spacing-md', 'type' => 'spacing', 'value' => '16px'],
            ['name' => 'spacing-lg', 'type' => 'spacing', 'value' => '32px'],
            ['name' => 'radius-sm', 'type' => 'radius', 'value' => '4px'],
            ['name' => 'radius-md', 'type' => 'radius', 'value' => '8px'],
            ['name' => 'radius-old', 'type' => 'radius', 'value' => '3px'],
            ['name' => 'font-body', 'type' => 'typography', 'value' => 'Inter, sans-serif'],
            ['name' => 'font-heading', 'type' => 'typography', 'value' => 'Poppins, sans-serif'],
            ['name' => 'font-size-md', 'type' => 'typography', 'value' => '1rem'],
        ]);

        // Two contrast pairs on white: one passes, one gives a warning.
        $color = fn (string $name) => $system->tokens()->firstWhere('name', $name);
        foreach (['gray-900', 'gray-500'] as $name) {
            $system->contrastPairs()->create([
                'foreground_token_id' => $color($name)->id,
                'background_token_id' => $color('white')->id,
                ...$calculator->check($color($name)->value, $color('white')->value),
            ]);
        }

        $publisher->publish($system, $users['owner'], 'First release');

        // Change a few things, so comparing version 2 with version 1 shows a difference.
        $color('primary-500')->update(['value' => '#1E3A5F']);
        $system->tokens()->where('name', 'radius-old')->delete();
        $system->tokens()->createMany([
            ['name' => 'accent-500', 'type' => 'color', 'value' => '#F59E0B', 'group' => 'brand'],
            ['name' => 'spacing-xl', 'type' => 'spacing', 'value' => '64px'],
        ]);

        $publisher->publish($system, $users['owner'], 'New brand color');
    }
}
