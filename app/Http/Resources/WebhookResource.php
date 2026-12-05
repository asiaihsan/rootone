<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebhookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            // The secret is only shown once, right after it is created or changed (see the controller).
            'last_delivery' => ($last = $this->deliveries()->latest('id')->first()) ? new WebhookDeliveryResource($last) : null,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
