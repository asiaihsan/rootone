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
            'snapshot' => $system->tokens()->orderBy('name')
                ->get(['name', 'type', 'value', 'group', 'description'])
                ->toArray(),
            'published_by' => $user->id,
        ]));

        $this->exporter->clearCache($system, $version->number);

        return $version;
    }
}
