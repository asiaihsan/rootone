<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DesignSystemController;
use App\Http\Controllers\Api\MemberController;
use Illuminate\Support\Facades\Route;

// Every URL in this file starts with /api/v1 (set in bootstrap/app.php).

// Public: no token needed
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Protected: a valid Sanctum token is required
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // ->can('update', 'system') asks DesignSystemPolicy::update() before the controller runs.
    Route::get('/systems', [DesignSystemController::class, 'index']);
    Route::post('/systems', [DesignSystemController::class, 'store']);
    Route::get('/systems/{system}', [DesignSystemController::class, 'show'])->can('view', 'system');
    Route::patch('/systems/{system}', [DesignSystemController::class, 'update'])->can('update', 'system');
    Route::delete('/systems/{system}', [DesignSystemController::class, 'destroy'])->can('delete', 'system');

    // scopeBindings: {user} must be a member of {system}, otherwise 404.
    Route::scopeBindings()->group(function () {
        Route::get('/systems/{system}/members', [MemberController::class, 'index'])->can('view', 'system');
        Route::post('/systems/{system}/members', [MemberController::class, 'store'])->can('manageMembers', 'system');
        Route::patch('/systems/{system}/members/{user}', [MemberController::class, 'update'])->can('manageMembers', 'system');
        Route::delete('/systems/{system}/members/{user}', [MemberController::class, 'destroy'])->can('manageMembers', 'system');
    });
});
