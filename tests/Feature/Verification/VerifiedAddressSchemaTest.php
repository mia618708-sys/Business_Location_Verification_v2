<?php

namespace Tests\Feature\Verification;

use App\Models\Business;
use App\Models\ExternalSearch;
use App\Models\ExternalSearchResult;
use App\Models\User;
use App\Models\Verification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifiedAddressSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_address_snapshot_fields_and_relationships_survive_persistence(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $business = Business::create(['original_name' => 'Usaha Beralamat']);
        $search = ExternalSearch::create([
            'business_id' => $business->id,
            'provider' => 'browser_assistant',
            'query' => 'Usaha Beralamat Palu',
            'status' => 'COMPLETED',
            'result_count' => 1,
        ]);
        $candidate = ExternalSearchResult::create([
            'external_search_id' => $search->id,
            'business_id' => $business->id,
            'provider' => 'browser_assistant',
            'title' => 'Usaha Beralamat',
            'address' => 'Jl. Sriwijaya, Lrg. Bakso, Kota Palu',
        ]);

        $business->forceFill([
            'verified_address' => 'Jl. Sriwijaya, Lrg. Bakso, Kota Palu',
            'verified_street' => 'Jl. Sriwijaya',
            'verified_lane' => 'Lrg. Bakso',
            'verified_address_source' => 'browser_assistant',
            'verified_address_candidate_id' => $candidate->id,
            'verified_address_verified_at' => now(),
            'verified_address_verified_by' => $user->id,
        ])->save();

        Verification::create([
            'business_id' => $business->id,
            'candidate_id' => $candidate->id,
            'status' => 'VALID',
            'verified_address' => 'Jl. Sriwijaya, Lrg. Bakso, Kota Palu',
            'verified_street' => 'Jl. Sriwijaya',
            'verified_lane' => 'Lrg. Bakso',
            'verified_address_source' => 'browser_assistant',
            'verified_by' => $user->id,
            'verified_at' => now(),
        ]);

        $business->refresh();
        $verification = Verification::query()->sole();

        $this->assertSame('Jl. Sriwijaya, Lrg. Bakso, Kota Palu', $business->verified_address);
        $this->assertSame('Jl. Sriwijaya', $business->verified_street);
        $this->assertSame('Lrg. Bakso', $business->verified_lane);
        $this->assertSame($candidate->id, $business->verifiedAddressCandidate->id);
        $this->assertSame($user->id, $business->verifiedAddressVerifier->id);
        $this->assertNotNull($business->verified_address_verified_at);
        $this->assertSame('Jl. Sriwijaya, Lrg. Bakso, Kota Palu', $verification->verified_address);
        $this->assertSame('browser_assistant', $verification->verified_address_source);
    }
}
