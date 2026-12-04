<?php

namespace App\Http\Requests\Version;

use Illuminate\Foundation\Http\FormRequest;

class DiffVersionRequest extends FormRequest
{
    public function rules(): array
    {
        return ['from' => ['required', 'integer', 'min:1']];
    }
}
