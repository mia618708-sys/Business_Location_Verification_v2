<?php

namespace App\Services;

use App\Enums\ValidationStatus;
use App\Models\Business;
use App\Models\ExternalSearchResult;

class BusinessPresenter
{
    public function __construct(
        private SearchSourceRegistry $sourceRegistry,
        private VerifiedAddressPrefillService $addressPrefillService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(Business $business): array
    {
        $data = $business->attributesToArray();
        $data['sls'] = $business->relationLoaded('sls') ? $business->sls?->toArray() : null;
        $data['primary_candidate'] = $business->primaryCandidate === null
            ? null
            : $this->candidate($business->primaryCandidate, $business);
        $data['location_provenance'] = $this->locationProvenance($business);
        $data['confidence_explanation'] = $this->confidenceExplanation($business);
        $data = array_merge($data, $this->addressPresentation($business));

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Business $business): array
    {
        return array_merge($this->summary($business), [
            'keywords' => $business->relationLoaded('keywords') ? $business->keywords->toArray() : [],
            'candidates' => $business->relationLoaded('candidates')
                ? $business->candidates->map(fn (ExternalSearchResult $candidate): array => $this->candidate($candidate, $business))->all()
                : [],
            'verifications' => $business->relationLoaded('verifications') ? $business->verifications->toArray() : [],
            'duplicate_candidates_as_source' => $business->relationLoaded('duplicateCandidatesAsSource')
                ? $business->duplicateCandidatesAsSource->toArray()
                : [],
            'duplicate_candidates_as_target' => $business->relationLoaded('duplicateCandidatesAsTarget')
                ? $business->duplicateCandidatesAsTarget->toArray()
                : [],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function scraperResult(Business $business): array
    {
        return [
            'id' => $business->id,
            'location_status' => $business->location_status,
            'validation_status' => $business->validation_status,
            'latitude' => $business->latitude,
            'longitude' => $business->longitude,
            'location_confidence' => $business->location_confidence,
            'location_source' => $business->location_source,
            'location_provenance' => $this->locationProvenance($business),
            'primary_candidate' => $business->primaryCandidate === null
                ? null
                : $this->candidate($business->primaryCandidate, $business),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function candidate(ExternalSearchResult $candidate, Business $business): array
    {
        return [
            'id' => $candidate->id,
            'business_id' => $candidate->business_id,
            'provider' => $candidate->provider,
            'external_id' => $candidate->external_id,
            'title' => $candidate->title,
            'address' => $candidate->address,
            'latitude' => $candidate->latitude,
            'longitude' => $candidate->longitude,
            'url' => $candidate->url,
            'phone' => $candidate->phone,
            'website' => $candidate->website,
            'category' => $candidate->category,
            'distance_to_sls_m' => $candidate->distance_to_sls_m,
            'score' => $candidate->score,
            'name_score' => $candidate->name_score,
            'admin_area_score' => $candidate->admin_area_score,
            'distance_score' => $candidate->distance_score,
            'address_score' => $candidate->address_score,
            'category_score' => $candidate->category_score,
            'consensus_score' => $candidate->consensus_score,
            'reason_codes' => $candidate->reason_codes,
            'scoring_version' => $candidate->scoring_version,
            'match_status' => $candidate->match_status,
            'is_selected' => $candidate->is_selected,
            'created_at' => $candidate->created_at?->toIso8601String(),
            'provenance' => $this->candidateProvenance($candidate, $business),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function locationProvenance(Business $business): ?array
    {
        if ($business->location_source === null) {
            return null;
        }

        if ($business->primaryCandidate !== null) {
            return $this->candidateProvenance($business->primaryCandidate, $business);
        }

        $source = $this->sourceRegistry->describe($business->location_source);

        return [
            'provider_key' => $source['key'],
            'provider_label' => $source['label'],
            'access_mode' => $source['access_mode'],
            'query' => null,
            'source_url' => $business->maps_url,
            'external_id' => null,
            'searched_at' => null,
            'captured_at' => $business->updated_at?->toIso8601String(),
            'keyword_type' => null,
            'scoring_version' => null,
            'selection_method' => $business->metadata['location_selection_method'] ?? 'manual',
            'coordinate_evidence_type' => $business->metadata['coordinate_evidence_type'] ?? 'manual_entry',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function candidateProvenance(ExternalSearchResult $candidate, Business $business): array
    {
        $source = $this->sourceRegistry->describe($candidate->provider);
        $search = $candidate->search;

        return [
            'provider_key' => $source['key'],
            'provider_label' => $source['label'],
            'access_mode' => $source['access_mode'],
            'query' => $search?->query,
            'source_url' => $candidate->url,
            'external_id' => $candidate->external_id,
            'searched_at' => $search?->finished_at?->toIso8601String(),
            'captured_at' => $candidate->created_at?->toIso8601String(),
            'keyword_type' => $search?->keyword?->keyword_type,
            'scoring_version' => $candidate->scoring_version,
            'selection_method' => $business->metadata['location_selection_method'] ?? 'automatic',
            'coordinate_evidence_type' => $business->metadata['coordinate_evidence_type'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function confidenceExplanation(Business $business): ?array
    {
        $candidate = $business->primaryCandidate;
        if ($business->location_confidence === null || $candidate === null) {
            return null;
        }

        $componentDefinitions = [
            ['key' => 'name', 'label' => 'Kecocokan nama', 'value' => $candidate->name_score, 'maximum' => 35],
            ['key' => 'administrative_area', 'label' => 'Kecocokan wilayah', 'value' => $candidate->admin_area_score, 'maximum' => 20],
            ['key' => 'distance', 'label' => 'Kedekatan lokasi', 'value' => $candidate->distance_score, 'maximum' => 15],
            ['key' => 'address', 'label' => 'Kecocokan alamat', 'value' => $candidate->address_score, 'maximum' => 10],
            ['key' => 'category', 'label' => 'Kecocokan kategori', 'value' => $candidate->category_score, 'maximum' => 10],
            ['key' => 'consensus', 'label' => 'Konsensus sumber', 'value' => $candidate->consensus_score, 'maximum' => 10],
        ];

        return [
            'total' => $business->location_confidence,
            'components' => $componentDefinitions,
            'reasons' => collect($candidate->reason_codes ?? [])
                ->map(fn (string $code): array => [
                    'code' => $code,
                    'label' => $this->reasonLabel($code),
                ])
                ->values()
                ->all(),
            'scoring_version' => $candidate->scoring_version,
            'provider_label' => $this->sourceRegistry->describe($candidate->provider)['label'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function addressPresentation(Business $business): array
    {
        $candidate = $business->primaryCandidate;
        $candidateSource = $candidate === null
            ? null
            : $this->sourceRegistry->describe($candidate->provider);
        $hasVerifiedAddress = $business->validation_status === ValidationStatus::Valid
            && $business->verified_address !== null;
        $prefill = $hasVerifiedAddress
            ? [
                'address' => $business->verified_address,
                'street' => $business->verified_street,
                'lane' => $business->verified_lane,
            ]
            : $this->addressPrefillService->fromAddress($candidate?->address);
        $verifiedSource = $business->verified_address_source === null
            ? null
            : $this->sourceRegistry->describe($business->verified_address_source);
        $verifier = $business->relationLoaded('verifiedAddressVerifier')
            ? $business->verifiedAddressVerifier
            : null;

        return [
            'source_address' => $business->address,
            'candidate_address' => $candidate === null ? null : [
                'address' => $candidate->address,
                'candidate_id' => $candidate->id,
                'provider_key' => $candidateSource['key'],
                'provider_label' => $candidateSource['label'],
            ],
            'address_verification_prefill' => $prefill,
            'verified_address' => $hasVerifiedAddress ? $business->verified_address : null,
            'verified_street' => $hasVerifiedAddress ? $business->verified_street : null,
            'verified_lane' => $hasVerifiedAddress ? $business->verified_lane : null,
            'verified_address_provenance' => ! $hasVerifiedAddress ? null : [
                'source' => $business->verified_address_source,
                'source_label' => $verifiedSource['label'],
                'candidate_id' => $business->verified_address_candidate_id,
                'verified_at' => $business->verified_address_verified_at?->toIso8601String(),
                'verified_by' => $verifier === null ? null : [
                    'id' => $verifier->id,
                    'name' => $verifier->name,
                ],
            ],
        ];
    }

    private function reasonLabel(string $code): string
    {
        return match ($code) {
            'EXACT_NAME' => 'Nama kandidat sama dengan nama sumber.',
            'HIGH_NAME_SIMILARITY' => 'Nama kandidat sangat mirip dengan nama sumber.',
            'SAME_VILLAGE' => 'Alamat kandidat berada di kelurahan yang sama.',
            'SAME_DISTRICT' => 'Alamat kandidat berada di kecamatan yang sama.',
            'SAME_CITY' => 'Alamat kandidat berada di Kota Palu.',
            'NEAR_SLS_REFERENCE' => 'Titik kandidat dekat dengan referensi wilayah SLS.',
            'OUTSIDE_SLS' => 'Titik kandidat berada jauh dari referensi wilayah SLS.',
            'CATEGORY_MATCH' => 'Kategori tempat tersedia sebagai bukti pendukung.',
            'GENERIC_NAME_PENALTY' => 'Nilai dikurangi karena nama terlalu umum.',
            default => 'Sinyal pendukung dari mesin pencocokan.',
        };
    }
}
