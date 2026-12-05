<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['number', 'notes', 'snapshot', 'published_by'])]
class Version extends Model
{
    protected function casts(): array
    {
        return ['snapshot' => 'array'];
    }

    // Versions are immutable: any attempt to change one is an error.
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Versions can never be changed.'));
    }

    public function designSystem(): BelongsTo
    {
        return $this->belongsTo(DesignSystem::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    // What changed between an older version and this one.
    public function changesSince(Version $older): array
    {
        $old = collect($older->snapshot)->keyBy('name');
        $new = collect($this->snapshot)->keyBy('name');

        return [
            'added' => $new->diffKeys($old)->values(),
            'removed' => $old->diffKeys($new)->values(),
            'changed' => $new->intersectByKeys($old)
                ->filter(fn ($token, $name) => $token !== $old[$name])
                ->map(fn ($token, $name) => ['name' => $token['name'], 'from' => $old[$name], 'to' => $token])
                ->values(),
        ];
    }
}
