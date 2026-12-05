<?php

namespace App\Http\Requests\Version;

use App\Services\TokenExporter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'format' => ['nullable', Rule::in(array_keys(TokenExporter::FORMATS))], // css, json, tailwind, ios or android
            'version' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
