<?php

namespace App\Http\Requests\SearchAssistant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IngestSearchObservationRequest extends FormRequest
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
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
            'worker_id' => ['required', 'string', 'max:100'],
            'attempt_id' => ['required', 'uuid'],
            'extension_version' => ['required', 'string', 'max:30'],
            'observation_state' => ['required', Rule::in(['DIRECT_PLACE'])],
            'query' => ['required', 'string', 'max:500'],
            'results' => ['required', 'array', 'size:1'],
            'results.*.title' => ['required', 'string', 'max:255'],
            'results.*.title_source' => ['required', Rule::in(['google_maps_dom'])],
            'results.*.observation_state' => ['required', Rule::in(['DIRECT_PLACE'])],
            'results.*.address' => ['nullable', 'string'],
            'results.*.latitude' => ['required', 'numeric', 'between:-90,90'],
            'results.*.longitude' => ['required', 'numeric', 'between:-180,180'],
            'results.*.url' => ['required', 'url'],
            'results.*.category' => ['nullable', 'string', 'max:160'],
            'results.*.external_id' => ['nullable', 'string', 'max:255'],
        ];
    }
}
