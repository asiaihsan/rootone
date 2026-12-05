<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\DesignSystem;
use App\Models\User;
use Illuminate\Auth\Access\Response;

// Each method answers yes or no. "No" becomes a 403 response.
class DesignSystemPolicy
{
    public function view(User $user, DesignSystem $system): bool
    {
        return $system->roleOf($user) !== null;
    }

    // Read and export published versions. "?User" means guests may ask too.
    public function viewVersions(?User $user, DesignSystem $system): bool|Response
    {
        if ($system->is_public) {
            return true;
        }

        return $user ? $this->view($user, $system) : Response::denyWithStatus(401, 'Unauthenticated.');
    }

    // Create, change and delete tokens, and create contrast pairs.
    public function editContent(User $user, DesignSystem $system): bool
    {
        return in_array($system->roleOf($user), [Role::Owner, Role::Editor], true);
    }

    public function update(User $user, DesignSystem $system): bool
    {
        return $system->roleOf($user) === Role::Owner;
    }

    public function delete(User $user, DesignSystem $system): bool
    {
        return $system->roleOf($user) === Role::Owner;
    }

    public function publish(User $user, DesignSystem $system): bool
    {
        return $system->roleOf($user) === Role::Owner;
    }

    public function manageMembers(User $user, DesignSystem $system): bool
    {
        return $system->roleOf($user) === Role::Owner;
    }

    // Webhooks have a secret and send data to other servers, so only owners may see or change them.
    public function manageWebhooks(User $user, DesignSystem $system): bool
    {
        return $system->roleOf($user) === Role::Owner;
    }
}
