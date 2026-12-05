<?php

namespace App\Services;

use App\Jobs\SendWebhook;
use App\Models\Version;

// Tells every webhook of a system that a new version was published.
class WebhookNotifier
{
    public function versionPublished(Version $version): void
    {
        // Read it back from the database, so the snapshot holds plain text like the older versions.
        $version = $version->fresh();
        $system = $version->designSystem;
        $webhooks = $system->webhooks;

        if ($webhooks->isEmpty()) {
            return;
        }

        // Compare with the version before. The first version has nothing before it: everything is "added".
        $previous = $system->versions()->where('number', '<', $version->number)->latest('number')->first();
        $changes = $version->changesSince($previous ?? new Version(['snapshot' => []]));

        $payload = json_encode([
            'event' => 'version.published',
            'system' => ['slug' => $system->slug, 'name' => $system->name],
            'version' => [
                'number' => $version->number,
                'notes' => $version->notes,
                'published_by' => $version->publisher?->name,
                'published_at' => $version->created_at->toIso8601String(),
            ],
            'changes' => [
                'added' => count($changes['added']),
                'removed' => count($changes['removed']),
                'changed' => count($changes['changed']),
            ],
        ], JSON_UNESCAPED_SLASHES);

        foreach ($webhooks as $webhook) {
            $delivery = $webhook->deliveries()->create([
                'event' => 'version.published',
                'version_number' => $version->number,
                'payload' => $payload,
            ]);

            SendWebhook::dispatch($delivery);
        }
    }
}
