<?php

namespace Tests\Feature\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_audit_logs_supports_custom_per_page_and_search(): void
    {
        for ($i = 0; $i < 30; $i++) {
            AuditLog::create([
                'user_id' => $this->admin->id,
                'action' => $i === 0 ? 'SPECIAL_ACTION_TEST' : 'LOGIN',
                'entity_type' => 'User',
                'entity_id' => $this->admin->id,
                'created_at' => now(),
            ]);
        }

        // Test custom per_page = 10
        $res10 = $this->actingAs($this->admin)->getJson('/api/v1/audit-logs?per_page=10');
        $res10->assertOk()
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonCount(10, 'data');

        // Test search query
        $resSearch = $this->actingAs($this->admin)->getJson('/api/v1/audit-logs?q=SPECIAL_ACTION');
        $resSearch->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.action', 'SPECIAL_ACTION_TEST');
    }

    public function test_user_performance_returns_leaderboard_and_gamified_xp(): void
    {
        $userA = User::factory()->operator()->create(['name' => 'Operator Champion']);
        $userB = User::factory()->operator()->create(['name' => 'Operator RunnerUp']);

        // User A performs 5 field verifications (100 XP each = 500 XP)
        for ($i = 0; $i < 5; $i++) {
            AuditLog::create([
                'user_id' => $userA->id,
                'action' => 'FIELD_VERIFICATION_SUBMITTED',
                'entity_type' => 'Business',
                'entity_id' => $i + 1,
                'created_at' => now(),
            ]);
        }

        // User B performs 1 login (5 XP)
        AuditLog::create([
            'user_id' => $userB->id,
            'action' => 'LOGIN',
            'entity_type' => 'User',
            'entity_id' => $userB->id,
            'created_at' => now(),
        ]);

        $res = $this->actingAs($this->admin)->getJson('/api/v1/audit-logs/user-performance?days=30');

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'leaderboard',
                    'total_logs',
                    'action_distribution',
                    'team_timeline',
                ],
            ]);

        $leaderboard = collect($res->json('data.leaderboard'));
        $top = $leaderboard->first();

        $this->assertEquals($userA->id, $top['id']);
        $this->assertEquals(1, $top['rank']);
        $this->assertGreaterThan(400, $top['xp']);
        $this->assertEquals(5, $top['metrics']['verifications']);
    }

    public function test_field_officer_can_access_leaderboard(): void
    {
        $fieldOfficer = User::factory()->fieldOfficer()->create(['name' => 'Field Officer 1']);

        $res = $this->actingAs($fieldOfficer)->getJson('/api/v1/leaderboard?days=30');
        $res->assertOk()
            ->assertJsonPath('success', true);
    }
}
