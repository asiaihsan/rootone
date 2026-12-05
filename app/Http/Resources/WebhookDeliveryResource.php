<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebhookDeliveryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event' => $this->event,
            'version_number' => $this->version_number,
            'status' => $this->status, // pending, retrying, success or failed
            'attempts' => $this->attempts,
            'response_status' => $this->response_status,
            'error' => $this->error,
            'payload' => json_decode($this->payload), // what was sent
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
