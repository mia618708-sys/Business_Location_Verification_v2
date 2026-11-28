<?php

declare(strict_types=1);

namespace App\Http\Requests\Verification;

use App\Enums\ValidationStatus;
use App\Models\Business;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVerificationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(ValidationStatus::class)],
            'note' => [
                'nullable',
                Rule::requiredIf(fn (): bool => in_array($this->input('status'), [
                    ValidationStatus::ClosedPermanently->value,
                    ValidationStatus::Ambiguous->value,
                ], true)),
                'string',
                'max:1000',
            ],
            'field_latitude' => ['nullable', 'required_with:field_longitude', 'numeric', 'between:-90,90', 'not_in:0'],
            'field_longitude' => ['nullable', 'required_with:field_latitude', 'numeric', 'between:-180,180', 'not_in:0'],
            'verified_address' => [
                'nullable',
                Rule::requiredIf($this->input('status') === ValidationStatus::Valid->value),
                'string',
                'max:1500',
            ],
            'verified_street' => ['nullable', 'string', 'max:255'],
            'verified_lane' => ['nullable', 'string', 'max:255'],
            'candidate_id' => [
                'nullable',
                Rule::exists('external_search_results', 'id')
                    ->where('business_id', $this->business()->id),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'note.required' => 'Catatan lapangan wajib diisi untuk status Tutup Permanen atau Ambigu.',
            'verified_address.required' => 'Alamat lengkap wajib diisi untuk status Valid.',
        ];
    }

    private function business(): Business
    {
        /** @var Business $business */
        $business = $this->route('business');

        return $business;
    }
}
