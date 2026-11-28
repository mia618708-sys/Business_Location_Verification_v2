<?php

namespace App\Http\Requests\SearchAssistant;

use Illuminate\Foundation\Http\FormRequest;

class ExchangePairingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^[A-Za-z0-9]{4}-[A-Za-z0-9]{4}$/'],
            'device_id' => ['required', 'uuid'],
            'device_name' => ['required', 'string', 'max:120'],
        ];
    }
}
