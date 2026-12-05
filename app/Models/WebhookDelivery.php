<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// One entry in the webhook log.
#[Fillable(['event', 'version_number', 'payload', 'status', 'attempts', 'response_status', 'error'])]
class WebhookDelivery extends Model
{
    public function webhook(): BelongsTo
    {
        return $this->belongsTo(Webhook::class);
    }
}
