<?php

namespace App\Http\Requests\SearchAssistant;

use Illuminate\Foundation\Http\FormRequest;

class CreatePairingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['device_name' => ['required', 'string', 'max:120']];
    }
}
