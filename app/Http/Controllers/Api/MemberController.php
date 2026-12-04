<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Member\StoreMemberRequest;
use App\Http\Requests\Member\UpdateMemberRequest;
use App\Http\Resources\MemberResource;
use App\Models\DesignSystem;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    public function index(DesignSystem $system): AnonymousResourceCollection
    {
        return MemberResource::collection($system->users()->orderBy('name')->get());
    }

    public function store(StoreMemberRequest $request, DesignSystem $system): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if ($system->roleOf($user) !== null) {
            throw ValidationException::withMessages(['email' => 'This user is already a member.']);
        }

        $system->users()->attach($user, ['role' => $request->validated('role')]);

        return (new MemberResource($system->users()->find($user->id)))->response()->setStatusCode(201);
    }

    public function update(UpdateMemberRequest $request, DesignSystem $system, User $user): MemberResource
    {
        if ($request->validated('role') !== Role::Owner->value) {
            $this->keepOneOwner($system, $user);
        }

        $system->users()->updateExistingPivot($user->id, ['role' => $request->validated('role')]);

        return new MemberResource($system->users()->find($user->id));
    }

    public function destroy(DesignSystem $system, User $user): Response
    {
        $this->keepOneOwner($system, $user);

        $system->users()->detach($user);

        return response()->noContent();
    }

    // Stops the request with a 422 if this user is the last owner.
    private function keepOneOwner(DesignSystem $system, User $user): void
    {
        if ($system->isOnlyOwner($user)) {
            throw ValidationException::withMessages(['role' => 'A system must always have at least one owner.']);
        }
    }
}
