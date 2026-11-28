<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\ValidationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Verification\StoreVerificationRequest;
use App\Models\Business;
use App\Models\ExternalSearchResult;
use App\Models\Verification;
use App\Services\AuditLogger;
use App\Services\LocationCandidateSelector;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class VerificationController extends Controller
{
    public function __construct(private LocationCandidateSelector $candidateSelector) {}

    /**
     * Submit field verification result.
     */
    public function verify(Business $business, StoreVerificationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $newValidationStatus = ValidationStatus::from($validated['status']);
        $previousValidationStatus = $business->validation_status;
        $previousVerifiedAddress = $business->verified_address;
        $hasFieldCoordinates = isset($validated['field_latitude'], $validated['field_longitude']);
        $actorId = $request->user()?->id;
        $verifiedAt = now();
        $submittedAddress = $this->trimNullable($validated['verified_address'] ?? null);
        $submittedStreet = $this->trimNullable($validated['verified_street'] ?? null);
        $submittedLane = $this->trimNullable($validated['verified_lane'] ?? null);
        $selectedCandidate = null;
        $verification = null;

        DB::transaction(function () use (
            $business,
            $validated,
            $newValidationStatus,
            $hasFieldCoordinates,
            $actorId,
            $verifiedAt,
            $submittedAddress,
            $submittedStreet,
            $submittedLane,
            &$selectedCandidate,
            &$verification,
        ): void {
            if ($hasFieldCoordinates) {
                $this->candidateSelector->applyManual(
                    $business,
                    (float) $validated['field_latitude'],
                    (float) $validated['field_longitude'],
                    null,
                    $actorId,
                );
                $business->refresh();
            } else {
                $candidateId = $validated['candidate_id'] ?? $business->primary_candidate_id;
                $selectedCandidate = $candidateId === null
                    ? null
                    : $business->candidates()->find($candidateId);
            }

            $addressSource = $this->addressSource($submittedAddress, $selectedCandidate);

            $verification = Verification::create([
                'business_id' => $business->id,
                'candidate_id' => $selectedCandidate?->id,
                'status' => $validated['status'],
                'note' => $validated['note'] ?? null,
                'field_latitude' => $validated['field_latitude'] ?? null,
                'field_longitude' => $validated['field_longitude'] ?? null,
                'verified_address' => $submittedAddress,
                'verified_street' => $submittedStreet,
                'verified_lane' => $submittedLane,
                'verified_address_source' => $addressSource,
                'verified_by' => $actorId,
                'verified_at' => $verifiedAt,
            ]);

            $activeAddress = $newValidationStatus === ValidationStatus::Valid;
            $business->update([
                'validation_status' => $newValidationStatus,
                'verified_address' => $activeAddress ? $submittedAddress : null,
                'verified_street' => $activeAddress ? $submittedStreet : null,
                'verified_lane' => $activeAddress ? $submittedLane : null,
                'verified_address_source' => $activeAddress ? $addressSource : null,
                'verified_address_candidate_id' => $activeAddress ? $selectedCandidate?->id : null,
                'verified_address_verified_at' => $activeAddress ? $verifiedAt : null,
                'verified_address_verified_by' => $activeAddress ? $actorId : null,
                'updated_by' => $actorId,
            ]);
        });

        AuditLogger::log(
            action: 'FIELD_VERIFICATION_SUBMITTED',
            entityType: 'Verification',
            entityId: $verification->id,
            before: [
                'validation_status' => $previousValidationStatus->value,
                'verified_address' => $previousVerifiedAddress,
            ],
            after: [
                'validation_status' => $newValidationStatus->value,
                'business_id' => $business->id,
                'candidate_id' => $verification->candidate_id,
                'verified_address' => $business->fresh()->verified_address,
                'verified_address_source' => $business->fresh()->verified_address_source,
            ],
        );

        return response()->json([
            'success' => true,
            'message' => 'Hasil verifikasi lapangan berhasil dicatat.',
            'data' => $verification->load('user:id,name'),
        ]);
    }

    private function addressSource(?string $address, ?ExternalSearchResult $candidate): ?string
    {
        if ($address === null) {
            return null;
        }

        if ($candidate !== null
            && $this->normalizeAddress($address) === $this->normalizeAddress($candidate->address)) {
            return $candidate->provider;
        }

        return 'manual';
    }

    private function normalizeAddress(?string $address): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $address)) ?? '');
    }

    private function trimNullable(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
