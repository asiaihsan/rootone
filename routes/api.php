<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContrastController;
use App\Http\Controllers\Api\DesignSystemController;
use App\Http\Controllers\Api\FigmaController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\TokenController;
use App\Http\Controllers\Api\VersionController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

// Every URL in this file starts with /api/v1 (set in bootstrap/app.php).

// Public: no token needed
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/contrast/check', [ContrastController::class, 'check']);

// Published versions: no token needed if the system is public (see DesignSystemPolicy::viewVersions)
// {version:number} finds the version by its number, inside this system only.
Route::middleware('can:viewVersions,system')->scopeBindings()->group(function () {
    Route::get('/systems/{system}/versions', [VersionController::class, 'index']);
    Route::get('/systems/{system}/versions/{version:number}', [VersionController::class, 'show']);
    Route::get('/systems/{system}/versions/{version:number}/diff', [VersionController::class, 'diff']);
    Route::get('/systems/{system}/export', [VersionController::class, 'export']);
});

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

    // scopeBindings: {user}, {token} and {webhook} must belong to {system}, otherwise 404.
    Route::scopeBindings()->group(function () {
        Route::get('/systems/{system}/members', [MemberController::class, 'index'])->can('view', 'system');
        Route::post('/systems/{system}/members', [MemberController::class, 'store'])->can('manageMembers', 'system');
        Route::patch('/systems/{system}/members/{user}', [MemberController::class, 'update'])->can('manageMembers', 'system');
        Route::delete('/systems/{system}/members/{user}', [MemberController::class, 'destroy'])->can('manageMembers', 'system');

        Route::get('/systems/{system}/tokens', [TokenController::class, 'index'])->can('view', 'system');
        Route::post('/systems/{system}/tokens', [TokenController::class, 'store'])->can('editContent', 'system');
        Route::post('/systems/{system}/tokens/import', [TokenController::class, 'import'])->can('editContent', 'system');
        Route::get('/systems/{system}/tokens/{token}', [TokenController::class, 'show'])->can('view', 'system');
        Route::patch('/systems/{system}/tokens/{token}', [TokenController::class, 'update'])->can('editContent', 'system');
        Route::delete('/systems/{system}/tokens/{token}', [TokenController::class, 'destroy'])->can('editContent', 'system');

        // Owners only. Called when a version is published.
        Route::middleware('can:manageWebhooks,system')->group(function () {
            Route::get('/systems/{system}/webhooks', [WebhookController::class, 'index']);
            Route::post('/systems/{system}/webhooks', [WebhookController::class, 'store']);
            Route::get('/systems/{system}/webhooks/{webhook}', [WebhookController::class, 'show']);
            Route::patch('/systems/{system}/webhooks/{webhook}', [WebhookController::class, 'update']);
            Route::delete('/systems/{system}/webhooks/{webhook}', [WebhookController::class, 'destroy']);
            Route::get('/systems/{system}/webhooks/{webhook}/deliveries', [WebhookController::class, 'deliveries']);
        });
    });

    Route::post('/systems/{system}/contrast-pairs', [ContrastController::class, 'store'])->can('editContent', 'system');
    Route::get('/systems/{system}/audit', [ContrastController::class, 'audit'])->can('view', 'system');

    Route::post('/systems/{system}/figma/sync', [FigmaController::class, 'sync'])->can('editContent', 'system');
    Route::post('/systems/{system}/versions', [VersionController::class, 'store'])->can('publish', 'system');
});
