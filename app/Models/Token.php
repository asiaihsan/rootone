<?php

namespace App\Models;

use App\Enums\TokenSource;
use App\Enums\TokenType;
use App\Observers\TokenObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// A design token (a color, a spacing...). Not a login token: Sanctum handles those.
#[Fillable(['name', 'type', 'value', 'group', 'description', 'source'])]
#[ObservedBy(TokenObserver::class)] // recalculates contrast when a color changes
class Token extends Model
{
    use HasFactory;

    protected $attributes = ['source' => 'manual'];

    protected function casts(): array
    {
        return [
            'type' => TokenType::class,
            'source' => TokenSource::class,
        ];
    }

    public function designSystem(): BelongsTo
    {
        return $this->belongsTo(DesignSystem::class);
    }
}
