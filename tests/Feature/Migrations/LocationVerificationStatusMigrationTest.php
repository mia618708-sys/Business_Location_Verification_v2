<?php

namespace Tests\Feature\Migrations;

use App\Enums\ValidationStatus;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationVerificationStatusMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_business_defaults_to_draft_verification(): void
    {
        $business = Business::create([
            'original_name' => 'Usaha Baru Belum Diverifikasi',
        ]);

        $this->assertSame(ValidationStatus::Draft, $business->validation_status);
    }

    public function test_manual_business_creation_returns_draft_verification(): void
    {
        $user = User::factory()->create(['role' => 'operator']);

        $response = $this->actingAs($user)->postJson('/api/v1/businesses', [
            'original_name' => 'Usaha Manual Baru',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.validation_status', 'DRAFT');

        $this->assertDatabaseHas('businesses', [
            'original_name' => 'Usaha Manual Baru',
            'validation_status' => 'DRAFT',
        ]);
    }
}
