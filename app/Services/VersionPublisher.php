<?php

namespace App\Services;

use App\Models\DesignSystem;
use App\Models\User;
use App\Models\Version;
use Illuminate\Support\Facades\DB;

// Copies all current tokens into a new version.
class VersionPublisher
{
    public function __construct(private TokenExporter $exporter, private WebhookNotifier $webhooks) {}

    public function publish(DesignSystem $system, User $user, ?string $notes = null): Version
    {
        $version = DB::transaction(fn () => $system->versions()->create([
            'number' => $system->versions()->max('number') + 1,
            'notes' => $notes,
            'snapshot' => $system->tokens()->with('aliasOf')->orderBy('name')->get()
                ->map(fn ($token) => [
                    ...$token->only(['name', 'type', 'value', 'group', 'description']),
                    // Only tokens that use these get the key, so older versions still compare cleanly.
                    ...($token->dark_value !== null ? ['dark_value' => $token->dark_value] : []),
                    ...($token->aliasOf ? ['alias_of' => $token->aliasOf->name] : []),
                ])
                ->toArray(),
            'published_by' => $user->id,
        ]));

        $this->exporter->clearCache($system, $version->number);
        $this->webhooks->versionPublished($version);

        return $version;
    }
}
