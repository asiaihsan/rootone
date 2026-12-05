<?php

namespace App\Http\Requests\Webhook;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWebhookRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'url' => ['sometimes', 'required', 'url:http,https', 'max:2048'],
            'secret' => ['sometimes', 'required', 'string', 'min:16', 'max:255'], // a new secret
        ];
    }
}
