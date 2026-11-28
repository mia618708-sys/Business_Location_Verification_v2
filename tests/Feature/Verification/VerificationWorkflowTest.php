<?php

declare(strict_types=1);

namespace Tests\Feature\Verification;

use App\Enums\LocationStatus;
use App\Enums\ValidationStatus;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\ExternalSearch;
use App\Models\ExternalSearchResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VerificationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_saves_draft_note_without_claiming_a_verification_outcome(): void
    {
        $user = User::factory()->fieldOfficer()->create();
        $business = Business::create(['original_name' => 'Usaha Masih Draft']);

        $response = $this->actingAs($user)->postJson("/api/v1/businesses/{$business->id}/verify", [
            'status' => 'DRAFT',
            'note' => 'Masih menunggu pengecekan lapangan kedua.',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.status', 'DRAFT')
            ->assertJsonPath('data.note', 'Masih menunggu pengecekan lapangan kedua.');

        $this->assertSame(ValidationStatus::Draft, $business->fresh()->validation_status);
        $this->assertDatabaseHas('verifications', [
            'business_id' => $business->id,
            'status' => 'DRAFT',
            'note' => 'Masih menunggu pengecekan lapangan kedua.',
        ]);
    }

    public function test_explicit_valid_verification_updates_business_and_audit_history(): void
    {
        $user = User::factory()->fieldOfficer()->create();
        $business = Business::create(['original_name' => 'Usaha Valid']);

        $response = $this->actingAs($user)->postJson("/api/v1/businesses/{$business->id}/verify", [
            'status' => 'VALID',
            'verified_address' => 'Jalan Veteran, Kota Palu',
            'note' => 'Titik dan papan nama sesuai.',
        ]);

        $response->assertOk()->assertJsonPath('data.status', 'VALID');
        $this->assertSame(ValidationStatus::Valid, $business->fresh()->validation_status);

        $audit = AuditLog::query()->where('action', 'FIELD_VERIFICATION_SUBMITTED')->sole();
        $this->assertSame('DRAFT', $audit->before_json['validation_status']);
        $this->assertSame('VALID', $audit->after_json['validation_status']);
        $this->assertSame($business->id, $audit->after_json['business_id']);
    }

    public function test_explicit_invalid_verification_updates_business_status(): void
    {
        $user = User::factory()->fieldOfficer()->create();
        $business = Business::create(['original_name' => 'Usaha Tidak Valid']);

        $response = $this->actingAs($user)->postJson("/api/v1/businesses/{$business->id}/verify", [
            'status' => 'INVALID',
            'note' => 'Titik bukan lokasi usaha yang dimaksud.',
        ]);

        $response->assertOk()->assertJsonPath('data.status', 'INVALID');
        $this->assertSame(ValidationStatus::Invalid, $business->fresh()->validation_status);
    }

    #[DataProvider('reviewOutcomeStatuses')]
    public function test_review_outcome_preserves_coordinates_and_clears_active_verified_address(string $status): void
    {
        $user = User::factory()->fieldOfficer()->create();
        $business = Business::create([
            'original_name' => 'Usaha Dengan Hasil Review',
            'location_status' => LocationStatus::Found,
            'latitude' => -0.8901185,
            'longitude' => 119.8642892,
            'validation_status' => ValidationStatus::Valid,
            'verified_address' => 'Alamat Valid Lama',
            'verified_address_source' => 'manual',
            'verified_address_verified_at' => now(),
            'verified_address_verified_by' => $user->id,
        ]);

        $response = $this->actingAs($user)->postJson("/api/v1/businesses/{$business->id}/verify", [
            'status' => $status,
            'note' => $status === 'CLOSED_PERMANENTLY'
                ? 'Papan menyatakan usaha tutup permanen.'
                : 'Terdapat dua tempat dengan identitas yang sama kuat.',
        ]);

        $response->assertOk()->assertJsonPath('data.status', $status);
        $business->refresh();
        $this->assertSame($status, $business->validation_status->value);
        $this->assertSame(LocationStatus::Found, $business->location_status);
        $this->assertSame(-0.8901185, $business->latitude);
        $this->assertSame(119.8642892, $business->longitude);
        $this->assertNull($business->verified_address);
        $this->assertDatabaseHas('verifications', [
            'business_id' => $business->id,
            'status' => $status,
        ]);
    }

    #[DataProvider('reviewOutcomeStatuses')]
    public function test_returns_422_when_review_outcome_has_no_field_note(string $status): void
    {
        $user = User::factory()->fieldOfficer()->create();
        $business = Business::create(['original_name' => 'Usaha Tanpa Catatan Review']);

        $this->actingAs($user)->postJson("/api/v1/businesses/{$business->id}/verify", [
            'status' => $status,
            'note' => '   ',
        ])->assertUnprocessable()->assertJsonValidationErrors('note');

        $this->assertSame(ValidationStatus::Draft, $business->fresh()->validation_status);
        $this->assertDatabaseCount('verifications', 0);
    }

    public function test_field_coordinates_use_manual_provenance_and_keep_explicit_final_status(): void
    {
        $user = User::factory()->fieldOfficer()->create();
        $business = Business::create(['original_name' => 'Usaha Verifikasi Bertitik']);

        $this->actingAs($user)->postJson("/api/v1/businesses/{$business->id}/verify", [
            'status' => 'VALID',
            'verified_address' => 'Jalan Kimaja, Kota Palu',
            'field_latitude' => -0.8901185,
            'field_longitude' => 119.8642892,
        ])->assertOk();

        $business->refresh();
        $this->assertSame(LocationStatus::Found, $business->location_status);
        $this->assertSame(ValidationStatus::Valid, $business->validation_status);
        $this->assertSame('manual', $business->location_source);
        $this->assertSame(-0.8901185, $business->latitude);
        $this->assertSame(119.8642892, $business->longitude);
    }

    public function test_returns_422_for_legacy_or_frontend_mismatched_status(): void
    {
        $user = User::factory()->fieldOfficer()->create();
        $business = Business::create(['original_name' => 'Usaha Status Salah']);

        $this->actingAs($user)->postJson("/api/v1/businesses/{$business->id}/verify", [
            'status' => 'MATCH',
        ])->assertUnprocessable();
    }

    public function test_returns_422_when_candidate_belongs_to_another_business(): void
    {
        $user = User::factory()->fieldOfficer()->create();
        $business = Business::create(['original_name' => 'Usaha Diverifikasi']);
        $otherBusiness = Business::create(['original_name' => 'Usaha Kandidat Lain']);
        $search = ExternalSearch::create([
            'business_id' => $otherBusiness->id,
            'provider' => 'browser_assistant',
            'query' => 'Usaha Kandidat Lain',
            'status' => 'COMPLETED',
            'result_count' => 1,
        ]);
        $candidate = ExternalSearchResult::create([
            'external_search_id' => $search->id,
            'business_id' => $otherBusiness->id,
            'provider' => 'browser_assistant',
            'title' => 'Usaha Kandidat Lain',
        ]);

        $this->actingAs($user)->postJson("/api/v1/businesses/{$business->id}/verify", [
            'status' => 'VALID',
            'verified_address' => 'Jalan Milik Kandidat Lain',
            'candidate_id' => $candidate->id,
        ])->assertUnprocessable();

        $this->assertSame(ValidationStatus::Draft, $business->fresh()->validation_status);
        $this->assertDatabaseCount('verifications', 0);
    }

    public function test_valid_requires_a_non_empty_verified_address(): void
    {
        $user = User::factory()->fieldOfficer()->create();
        $business = Business::create(['original_name' => 'Usaha Tanpa Alamat Valid']);

        $this->actingAs($user)->postJson("/api/v1/businesses/{$business->id}/verify", [
            'status' => 'VALID',
            'verified_address' => '   ',
        ])->assertUnprocessable()->assertJsonValidationErrors('verified_address');

        $this->assertSame(ValidationStatus::Draft, $business->fresh()->validation_status);
        $this->assertDatabaseCount('verifications', 0);
    }

    public function test_valid_snapshots_selected_candidate_address_and_provenance(): void
    {
        $user = User::factory()->fieldOfficer()->create();
        $business = Business::create(['original_name' => 'Usaha Kandidat Beralamat']);
        $candidate = $this->createCandidate(
            $business,
            'Jl. Sriwijaya, Lrg. Bakso, Besusu Barat, Kota Palu',
        );
        $business->update(['primary_candidate_id' => $candidate->id]);

        $this->actingAs($user)->postJson("/api/v1/businesses/{$business->id}/verify", [
            'status' => 'VALID',
            'candidate_id' => $candidate->id,
            'verified_address' => 'Jl. Sriwijaya, Lrg. Bakso, Besusu Barat, Kota Palu',
            'verified_street' => 'Jl. Sriwijaya',
            'verified_lane' => 'Lrg. Bakso',
        ])->assertOk()->assertJsonPath('data.verified_address_source', 'browser_assistant');

        $business->refresh();
        $this->assertSame(ValidationStatus::Valid, $business->validation_status);
        $this->assertSame('Jl. Sriwijaya, Lrg. Bakso, Besusu Barat, Kota Palu', $business->verified_address);
        $this->assertSame('Jl. Sriwijaya', $business->verified_street);
        $this->assertSame('Lrg. Bakso', $business->verified_lane);
        $this->assertSame('browser_assistant', $business->verified_address_source);
        $this->assertSame($candidate->id, $business->verified_address_candidate_id);
        $this->assertSame($user->id, $business->verified_address_verified_by);
        $this->assertNotNull($business->verified_address_verified_at);

        $this->assertDatabaseHas('verifications', [
            'business_id' => $business->id,
            'candidate_id' => $candidate->id,
            'verified_address' => 'Jl. Sriwijaya, Lrg. Bakso, Besusu Barat, Kota Palu',
            'verified_address_source' => 'browser_assistant',
        ]);
    }

    public function test_corrected_candidate_address_is_recorded_as_manual(): void
    {
        $user = User::factory()->fieldOfficer()->create();
        $business = Business::create(['original_name' => 'Usaha Alamat Dikoreksi']);
        $candidate = $this->createCandidate($business, 'Besusu Barat, Kota Palu');
        $business->update(['primary_candidate_id' => $candidate->id]);

        $this->actingAs($user)->postJson("/api/v1/businesses/{$business->id}/verify", [
            'status' => 'VALID',
            'candidate_id' => $candidate->id,
            'verified_address' => 'Jl. Sriwijaya No. 10, Besusu Barat, Kota Palu',
            'verified_street' => 'Jl. Sriwijaya',
        ])->assertOk();

        $business->refresh();
        $this->assertSame('manual', $business->verified_address_source);
        $this->assertSame($candidate->id, $business->verified_address_candidate_id);
    }

    public function test_draft_clears_active_snapshot_but_keeps_address_in_verification_history(): void
    {
        $user = User::factory()->fieldOfficer()->create();
        $business = Business::create([
            'original_name' => 'Usaha Kembali Draft',
            'validation_status' => ValidationStatus::Valid,
            'verified_address' => 'Alamat Valid Lama',
            'verified_address_source' => 'manual',
            'verified_address_verified_at' => now(),
            'verified_address_verified_by' => $user->id,
        ]);

        $this->actingAs($user)->postJson("/api/v1/businesses/{$business->id}/verify", [
            'status' => 'DRAFT',
            'verified_address' => 'Alamat Masih Ditinjau',
        ])->assertOk();

        $business->refresh();
        $this->assertSame(ValidationStatus::Draft, $business->validation_status);
        $this->assertNull($business->verified_address);
        $this->assertNull($business->verified_address_source);
        $this->assertDatabaseHas('verifications', [
            'business_id' => $business->id,
            'status' => 'DRAFT',
            'verified_address' => 'Alamat Masih Ditinjau',
        ]);
    }

    public function test_invalid_clears_active_verified_address_snapshot(): void
    {
        $user = User::factory()->fieldOfficer()->create();
        $business = Business::create([
            'original_name' => 'Usaha Alamat Tidak Valid',
            'validation_status' => ValidationStatus::Valid,
            'verified_address' => 'Alamat Valid Lama',
            'verified_address_source' => 'manual',
            'verified_address_verified_at' => now(),
            'verified_address_verified_by' => $user->id,
        ]);

        $this->actingAs($user)->postJson("/api/v1/businesses/{$business->id}/verify", [
            'status' => 'INVALID',
            'note' => 'Alamat kandidat tidak sesuai.',
        ])->assertOk();

        $business->refresh();
        $this->assertSame(ValidationStatus::Invalid, $business->validation_status);
        $this->assertNull($business->verified_address);
        $this->assertNull($business->verified_address_verified_by);
    }

    public function test_returns_401_when_verification_is_submitted_without_authentication(): void
    {
        $business = Business::create(['original_name' => 'Usaha Tanpa Otorisasi']);

        $this->postJson("/api/v1/businesses/{$business->id}/verify", [
            'status' => 'VALID',
        ])->assertUnauthorized();

        $this->assertSame(ValidationStatus::Draft, $business->fresh()->validation_status);
    }

    private function createCandidate(Business $business, string $address): ExternalSearchResult
    {
        $search = ExternalSearch::create([
            'business_id' => $business->id,
            'provider' => 'browser_assistant',
            'query' => $business->original_name.' Palu',
            'status' => 'COMPLETED',
            'result_count' => 1,
        ]);

        return ExternalSearchResult::create([
            'external_search_id' => $search->id,
            'business_id' => $business->id,
            'provider' => 'browser_assistant',
            'title' => $business->original_name,
            'address' => $address,
        ]);
    }

    /** @return array<string, array{string}> */
    public static function reviewOutcomeStatuses(): array
    {
        return [
            'tutup permanen' => ['CLOSED_PERMANENTLY'],
            'ambigu' => ['AMBIGUOUS'],
        ];
    }
}
