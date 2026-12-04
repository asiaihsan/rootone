<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\DesignSystem\StoreDesignSystemRequest;
use App\Http\Requests\DesignSystem\UpdateDesignSystemRequest;
use App\Http\Resources\DesignSystemResource;
use App\Models\DesignSystem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class DesignSystemController extends Controller
{
    // Only the systems the logged-in user is a member of.
    public function index(Request $request): AnonymousResourceCollection
    {
        $systems = $request->user()->designSystems()->orderBy('name')->paginate(15);

        return DesignSystemResource::collection($systems);
    }

    public function store(StoreDesignSystemRequest $request): JsonResponse
    {
        $user = $request->user();

        // Transaction: both steps succeed, or neither is saved.
        $system = DB::transaction(function () use ($request, $user) {
            $system = DesignSystem::create([
                ...$request->validated(),
                'slug' => DesignSystem::makeSlug($request->validated('name')),
                'owner_id' => $user->id,
            ]);

            $system->users()->attach($user, ['role' => Role::Owner->value]);

            return $system;
        });

        return (new DesignSystemResource($system))->response()->setStatusCode(201);
    }

    public function show(DesignSystem $system): DesignSystemResource
    {
        return new DesignSystemResource($system);
    }

    // The slug never changes, so saved links keep working after a rename.
    public function update(UpdateDesignSystemRequest $request, DesignSystem $system): DesignSystemResource
    {
        $system->update($request->validated());

        return new DesignSystemResource($system);
    }

    public function destroy(DesignSystem $system): Response
    {
        $system->delete();

        return response()->noContent();
    }
}
