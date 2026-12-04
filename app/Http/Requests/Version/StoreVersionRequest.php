<?php

namespace App\Http\Requests\Version;

use Illuminate\Foundation\Http\FormRequest;

class StoreVersionRequest extends FormRequest
{
    public function rules(): array
    {
        return ['notes' => ['nullable', 'string', 'max:1000']];
    }
}
