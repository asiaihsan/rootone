<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        // The User model hashes the password automatically (see its casts).
        $user = User::create($request->validated());

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function login(LoginRequest $request): UserResource
    {
        $user = User::where('email', $request->validated('email'))->first();

        // Same message for both cases, so nobody can find out which emails exist.
        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            abort(401, 'Invalid email or password.');
        }

        $token = $user->createToken('api')->plainTextToken;

        return (new UserResource($user))->additional(['token' => $token]);
    }

    public function logout(Request $request): Response
    {
        // Deletes only the token used for this request.
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
