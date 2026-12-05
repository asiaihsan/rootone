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
use Illuminate\Database\Eloquent\Relations\HasMany;

// A design token (a color, a spacing...). Not a login token: Sanctum handles those.
// An alias is a token that refers to another one, like button-bg -> primary-500. Its "value" and
// "dark_value" always hold the values of the token it refers to, kept up to date by TokenObserver.
// dark_value is optional: null means the token looks the same in dark mode.
#[Fillable(['name', 'type', 'value', 'dark_value', 'alias_of_id', 'group', 'description', 'source'])]
#[ObservedBy(TokenObserver::class)] // recalculates contrast and updates aliases when a value changes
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

    // The token this one refers to.
    public function aliasOf(): BelongsTo
    {
        return $this->belongsTo(Token::class, 'alias_of_id');
    }

    // The tokens that refer to this one.
    public function aliases(): HasMany
    {
        return $this->hasMany(Token::class, 'alias_of_id');
    }

    // "{primary-500}" -> "primary-500". Null if the value is not an alias.
    public static function aliasName(string $value): ?string
    {
        return preg_match('/^\{([a-z0-9]+(?:-[a-z0-9]+)*)\}$/', $value, $match) ? $match[1] : null;
    }

    // True if pointing this token at $target would make a loop, like a -> b -> a.
    public function wouldLoop(Token $target): bool
    {
        // Follow the chain from $target. If we come back to this token, it is a loop.
        for ($token = $target; $token; $token = $token->aliasOf) {
            if ($token->is($this)) {
                return true;
            }
        }

        return false;
    }
}
