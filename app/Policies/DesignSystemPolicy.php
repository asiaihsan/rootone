<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\DesignSystem;
use App\Models\User;

// Each method answers yes or no. "No" becomes a 403 response.
class DesignSystemPolicy
{
    public function view(User $user, DesignSystem $system): bool
    {
        return $system->roleOf($user) !== null;
    }

    public function update(User $user, DesignSystem $system): bool
    {
        return $system->roleOf($user) === Role::Owner;
    }

    public function delete(User $user, DesignSystem $system): bool
    {
        return $system->roleOf($user) === Role::Owner;
    }

    public function manageMembers(User $user, DesignSystem $system): bool
    {
        return $system->roleOf($user) === Role::Owner;
    }
}
