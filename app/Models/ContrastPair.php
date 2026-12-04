<?php

namespace App\Models;

use App\Enums\ContrastLevel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['foreground_token_id', 'background_token_id', 'ratio', 'level'])]
class ContrastPair extends Model
{
    protected function casts(): array
    {
        return [
            'ratio' => 'float',
            'level' => ContrastLevel::class,
        ];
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
