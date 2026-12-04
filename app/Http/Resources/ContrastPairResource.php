<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContrastPairResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'foreground' => $this->foreground->only(['id', 'name', 'value']),
            'background' => $this->background->only(['id', 'name', 'value']),
            'ratio' => $this->ratio,
            'level' => $this->level,
        ];
    }
}
