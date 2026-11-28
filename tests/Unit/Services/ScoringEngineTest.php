<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Business;
use App\Models\ExternalSearchResult;
use App\Services\ScoringEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScoringEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_v2_gives_name_the_largest_weight_and_accepts_complete_exact_evidence(): void
    {
        $business = Business::create(['original_name' => 'Cuci Motor Komplit Depi']);
        $candidate = new ExternalSearchResult([
            'title' => 'Cuci Motor Komplit Depi',
            'address' => 'Besusu Barat, Kota Palu',
            'category' => 'Tempat Pencucian Mobil',
        ]);

        $score = app(ScoringEngine::class)->score($business, $candidate);

        $this->assertSame(55.0, $score['name_score']);
        $this->assertSame(15.0, $score['admin_area_score']);
        $this->assertSame(10.0, $score['category_score']);
        $this->assertSame(80.0, $score['score']);
        $this->assertSame('HIGH_CONFIDENCE', $score['match_status']);
        $this->assertSame('v2.0', $score['scoring_version']);
    }

    public function test_alias_can_supply_strong_name_evidence(): void
    {
        $business = Business::create(['original_name' => 'Muhamad Amin']);
        $business->aliases()->create(['alias' => 'Toko Amin Jaya', 'source' => 'manual', 'priority' => 1]);
        $candidate = new ExternalSearchResult([
            'title' => 'Toko Amin Jaya',
            'address' => 'Kota Palu',
            'category' => 'Toko',
        ]);

        $score = app(ScoringEngine::class)->score($business, $candidate);

        $this->assertSame(55.0, $score['name_score']);
        $this->assertContains('EXACT_NAME', $score['reason_codes']);
    }

    public function test_person_name_without_category_requires_review_even_when_name_matches(): void
    {
        $business = Business::create(['original_name' => 'Muhamad Amin']);
        $candidate = new ExternalSearchResult([
            'title' => 'Muhamad Amin',
            'address' => 'Kota Palu',
        ]);

        $score = app(ScoringEngine::class)->score($business, $candidate);

        $this->assertContains('PERSON_NAME_REVIEW', $score['reason_codes']);
        $this->assertSame('NEEDS_REVIEW', $score['match_status']);
    }
}
