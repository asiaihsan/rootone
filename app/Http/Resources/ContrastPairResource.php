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
            'foreground' => $this->foreground->only(['id', 'name', 'value', 'dark_value']),
            'background' => $this->background->only(['id', 'name', 'value', 'dark_value']),
            'ratio' => $this->ratio,
            'level' => $this->level,
            'dark_ratio' => $this->dark_ratio, // null if dark mode looks the same
            'dark_level' => $this->dark_level,
        ];
    }
}
