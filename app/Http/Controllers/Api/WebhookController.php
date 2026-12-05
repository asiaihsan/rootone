<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Webhook\StoreWebhookRequest;
use App\Http\Requests\Webhook\UpdateWebhookRequest;
use App\Http\Resources\WebhookDeliveryResource;
use App\Http\Resources\WebhookResource;
use App\Models\DesignSystem;
use App\Models\Webhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class WebhookController extends Controller
{
    public function index(DesignSystem $system): AnonymousResourceCollection
    {
        return WebhookResource::collection($system->webhooks()->oldest('id')->get());
    }

    public function store(StoreWebhookRequest $request, DesignSystem $system): JsonResponse
    {
        $webhook = $system->webhooks()->create([
            'url' => $request->validated('url'),
            'secret' => $request->validated('secret') ?? Str::random(40),
        ]);

        return $this->withSecret($webhook)->setStatusCode(201);
    }

    public function show(DesignSystem $system, Webhook $webhook): WebhookResource
    {
        return new WebhookResource($webhook);
    }

    public function update(UpdateWebhookRequest $request, DesignSystem $system, Webhook $webhook): JsonResponse|WebhookResource
    {
        $webhook->update($request->validated());

        // Show a new secret once, like when creating.
        return $request->has('secret') ? $this->withSecret($webhook) : new WebhookResource($webhook);
    }

    public function destroy(DesignSystem $system, Webhook $webhook): Response
    {
        $webhook->delete();

        return response()->noContent();
    }

    // The log, newest first.
    public function deliveries(DesignSystem $system, Webhook $webhook): AnonymousResourceCollection
    {
        return WebhookDeliveryResource::collection($webhook->deliveries()->latest('id')->paginate(15));
    }

    // The secret is shown only here. After that it is never shown again, like a password.
    private function withSecret(Webhook $webhook): JsonResponse
    {
        return (new WebhookResource($webhook))
            ->additional(['secret' => $webhook->secret, 'message' => 'Save the secret now: it will not be shown again.'])
            ->response();
    }
}
