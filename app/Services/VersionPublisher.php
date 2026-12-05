<?php

namespace App\Services;

use App\Models\DesignSystem;
use App\Models\User;
use App\Models\Version;
use Illuminate\Support\Facades\DB;

// Copies all current tokens into a new version.
class VersionPublisher
{
    public function __construct(private TokenExporter $exporter) {}

    public function publish(DesignSystem $system, User $user, ?string $notes = null): Version
    {
        $version = DB::transaction(fn () => $system->versions()->create([
            'number' => $system->versions()->max('number') + 1,
            'notes' => $notes,
            'snapshot' => $system->tokens()->with('aliasOf')->orderBy('name')->get()
                ->map(fn ($token) => [
                    ...$token->only(['name', 'type', 'value', 'group', 'description']),
                    // Only aliases get this key, so older versions still compare cleanly.
                    ...($token->aliasOf ? ['alias_of' => $token->aliasOf->name] : []),
                ])
                ->toArray(),
            'published_by' => $user->id,
        ]));

        $this->exporter->clearCache($system, $version->number);

        return $version;
    }
}
