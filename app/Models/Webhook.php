<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// A URL that Rootone calls when a new version is published.
#[Fillable(['url', 'secret'])]
#[Hidden(['secret'])]
class Webhook extends Model
{
    protected function casts(): array
    {
        return ['secret' => 'encrypted']; // stored encrypted, readable here as normal text
    }

    public function designSystem(): BelongsTo
    {
        return $this->belongsTo(DesignSystem::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    // The signature the receiver can check: proof that the body came from us and was not changed.
    public function sign(string $body): string
    {
        return 'sha256='.hash_hmac('sha256', $body, $this->secret);
    }
}
