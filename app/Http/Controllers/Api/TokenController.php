<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Token\ImportTokensRequest;
use App\Http\Requests\Token\IndexTokenRequest;
use App\Http\Requests\Token\StoreTokenRequest;
use App\Http\Requests\Token\UpdateTokenRequest;
use App\Http\Resources\TokenResource;
use App\Models\DesignSystem;
use App\Models\Token;
use App\Services\AliasResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TokenController extends Controller
{
    // Example: ?filter[type]=color&search=primary&sort=-created_at&page=2
    public function index(IndexTokenRequest $request, DesignSystem $system): AnonymousResourceCollection
    {
        $type = $request->validated('filter.type');
        $group = $request->validated('filter.group');
        $search = $request->validated('search');
        $sort = $request->validated('sort') ?? 'name';

        // when() only adds the condition if the value was sent.
        $tokens = $system->tokens()
            ->with('aliasOf') // for "alias_of" in the answer, in one query instead of one per token
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($group, fn ($query) => $query->where('group', $group))
            ->when($search, fn ($query) => $query->whereAny(['name', 'description'], 'like', "%$search%"))
            // A minus sign in front means descending order.
            ->orderBy(ltrim($sort, '-'), str_starts_with($sort, '-') ? 'desc' : 'asc')
            ->orderBy('id') // keeps pages stable when two tokens have the same date
            ->paginate(15)
            ->withQueryString(); // keeps the filters in the "next page" links

        return TokenResource::collection($tokens);
    }

    public function store(StoreTokenRequest $request, DesignSystem $system, AliasResolver $aliases): JsonResponse
    {
        $token = $system->tokens()->create($aliases->resolve($system, $request->validated()));

        return (new TokenResource($token))->response()->setStatusCode(201);
    }

    // All or nothing: if one token fails to save, none are saved.
    public function import(ImportTokensRequest $request, DesignSystem $system, AliasResolver $aliases): JsonResponse
    {
        // One by one and in order, so an alias can refer to a token earlier in the list.
        $tokens = DB::transaction(fn () => collect($request->validated('tokens'))
            ->map(fn ($data) => $system->tokens()->create($aliases->resolve($system, $data)))
        );

        return TokenResource::collection($tokens)->response()->setStatusCode(201);
    }

    public function show(DesignSystem $system, Token $token): TokenResource
    {
        return new TokenResource($token);
    }

    public function update(UpdateTokenRequest $request, DesignSystem $system, Token $token, AliasResolver $aliases): TokenResource
    {
        $token->update($aliases->resolve($system, $request->validated()));

        return new TokenResource($token->load('aliasOf')); // load again: the alias may have changed
    }

    public function destroy(DesignSystem $system, Token $token): Response
    {
        // Deleting it would leave the aliases pointing at nothing.
        if ($names = $token->aliases()->pluck('name')->implode(', ')) {
            throw ValidationException::withMessages([
                'token' => "These tokens refer to {$token->name}: $names. Change or delete them first.",
            ]);
        }

        $token->delete();

        return response()->noContent();
    }
}
