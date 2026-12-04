<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VersionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'number' => $this->number,
            'notes' => $this->notes,
            'published_by' => $this->publisher->name,
            'published_at' => $this->created_at,
            // The list of versions does not load the snapshot, so it is left out there.
            'tokens' => $this->whenHas('snapshot'),
        ];
    }
}
