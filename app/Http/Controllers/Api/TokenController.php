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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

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

    public function store(StoreTokenRequest $request, DesignSystem $system): JsonResponse
    {
        $token = $system->tokens()->create($request->validated());

        return (new TokenResource($token))->response()->setStatusCode(201);
    }

    // All or nothing: if one token fails to save, none are saved.
    public function import(ImportTokensRequest $request, DesignSystem $system): JsonResponse
    {
        $tokens = DB::transaction(
            fn () => $system->tokens()->createMany($request->validated('tokens'))
        );

        return TokenResource::collection($tokens)->response()->setStatusCode(201);
    }

    public function show(DesignSystem $system, Token $token): TokenResource
    {
        return new TokenResource($token);
    }

    public function update(UpdateTokenRequest $request, DesignSystem $system, Token $token): TokenResource
    {
        $token->update($request->validated());

        return new TokenResource($token);
    }

    public function destroy(DesignSystem $system, Token $token): Response
    {
        $token->delete();

        return response()->noContent();
    }
}
