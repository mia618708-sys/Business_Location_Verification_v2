<?php

declare(strict_types=1);

namespace Tests\Feature\Search;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExtensionDistributionTest extends TestCase
{
    use RefreshDatabase;

    public function test_userscript_is_served_from_canonical_v2_source(): void
    {
        $user = User::factory()->operator()->create();
        $response = $this->actingAs($user)->get('/api/v1/search-assistant/script');

        $response->assertOk();
        $response->assertSee("const EXTENSION_VERSION = '2.4.1';", false);
        $response->assertSee('classifyObservationSnapshot', false);
        $response->assertSee('palu-append-palu-checkbox', false);
        $response->assertSee('palu-manual-ambiguity-checkbox', false);
        $response->assertDontSee('firstResultCard.click()', false);
    }
}
