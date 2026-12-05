<?php

namespace App\Http\Requests\Webhook;

use Illuminate\Foundation\Http\FormRequest;

class StoreWebhookRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'url' => ['required', 'url:http,https', 'max:2048'],
            // Optional: if no secret is sent, Rootone makes one.
            'secret' => ['nullable', 'string', 'min:16', 'max:255'],
        ];
    }
}
