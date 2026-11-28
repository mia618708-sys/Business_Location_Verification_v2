<?php

namespace Tests\Feature\Auth;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EndpointPermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    public static function fieldOfficerDeniedEndpoints(): array
    {
        return [
            'create business' => ['POST', '/api/v1/businesses'],
            'bulk delete businesses' => ['POST', '/api/v1/businesses/bulk-delete'],
            'list imports' => ['GET', '/api/v1/imports'],
            'batch scrape businesses' => ['POST', '/api/v1/businesses/batch-search'],
            'list duplicate candidates' => ['GET', '/api/v1/duplicates'],
            'create SLS' => ['POST', '/api/v1/sls'],
            'list officers' => ['GET', '/api/v1/officers'],
            'read audit logs' => ['GET', '/api/v1/audit-logs'],
        ];
    }

    #[DataProvider('fieldOfficerDeniedEndpoints')]
    public function test_returns_403_for_field_officer_on_restricted_endpoint_family(
        string $method,
        string $uri,
    ): void {
        $user = User::factory()->fieldOfficer()->create();

        $this->actingAs($user)
            ->json($method, $uri)
            ->assertForbidden()
            ->assertJsonPath('errors.0.code', 'PERMISSION_DENIED');
    }

    public function test_returns_403_for_operator_on_verification_endpoint(): void
    {
        $user = User::factory()->operator()->create();
        $business = Business::create(['original_name' => 'Usaha Uji Izin']);

        $this->actingAs($user)
            ->postJson("/api/v1/businesses/{$business->id}/verify", [
                'status' => 'DRAFT',
            ])
            ->assertForbidden()
            ->assertJsonPath('errors.0.detail', 'verification.submit');
    }

    public function test_field_officer_can_view_businesses_and_dashboard(): void
    {
        $user = User::factory()->fieldOfficer()->create();

        $this->actingAs($user)->getJson('/api/v1/businesses')->assertOk();
        $this->actingAs($user)->getJson('/api/v1/dashboard/summary')->assertOk();
    }
}
