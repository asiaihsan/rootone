<?php

namespace App\Models;

use App\Enums\ContrastLevel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['foreground_token_id', 'background_token_id', 'ratio', 'level', 'dark_ratio', 'dark_level'])]
class ContrastPair extends Model
{
    protected function casts(): array
    {
        return [
            'ratio' => 'float',
            'level' => ContrastLevel::class,
            'dark_ratio' => 'float',
            'dark_level' => ContrastLevel::class,
        ];
    }

    // The lower result of light and dark mode, used by the audit.
    public function worstLevel(): ContrastLevel
    {
        return ContrastLevel::fromRatio(min($this->ratio, $this->dark_ratio ?? $this->ratio));
    }

    // The text color.
    public function foreground(): BelongsTo
    {
        return $this->belongsTo(Token::class, 'foreground_token_id');
    }

    public function background(): BelongsTo
    {
        return $this->belongsTo(Token::class, 'background_token_id');
    }
}
