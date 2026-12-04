<?php

namespace Tests;

use App\Enums\Role;
use App\Models\DesignSystem;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    // Creates a user who has the given role in the system.
    protected function member(DesignSystem $system, Role $role): User
    {
        $user = User::factory()->create();
        $system->users()->attach($user, ['role' => $role->value]);

        return $user;
    }
}
