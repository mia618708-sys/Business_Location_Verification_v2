<?php

declare(strict_types=1);

namespace App\Http\Requests\Duplicates;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BulkMergeDuplicatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'minimum_score' => ['required', 'integer', 'min:50', 'max:100'],
            'after_id' => ['sometimes', 'integer', 'min:0'],
            'chunk_size' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'minimum_score.required' => 'Persentase minimal wajib dipilih.',
            'minimum_score.min' => 'Persentase minimal paling rendah adalah 50%.',
            'minimum_score.max' => 'Persentase minimal paling tinggi adalah 100%.',
            'chunk_size.max' => 'Maksimal 20 pasangan dapat diproses per permintaan.',
        ];
    }
}
