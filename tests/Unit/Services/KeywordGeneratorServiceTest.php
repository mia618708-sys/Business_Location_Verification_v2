<?php

namespace Tests\Unit\Services;

use App\Models\Business;
use App\Models\Sls;
use App\Services\BusinessNameNormalizer;
use App\Services\BusinessNameStrategyClassifier;
use App\Services\KeywordGeneratorService;
use Tests\TestCase;

class KeywordGeneratorServiceTest extends TestCase
{
    protected KeywordGeneratorService $generator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->generator = new KeywordGeneratorService(
            new BusinessNameNormalizer,
            new BusinessNameStrategyClassifier,
        );
    }

    public function test_generates_tiered_keywords(): void
    {
        $business = new Business([
            'original_name' => 'SMPN 4 BIAU',
            'normalized_name' => 'smpn 4 biau',
        ]);

        $keywords = $this->generator->generate($business);

        $this->assertNotEmpty($keywords);
        $types = array_column($keywords, 'keyword_type');

        $this->assertContains('EXACT', $types);
        $this->assertContains('NAME_CITY', $types);
        $this->assertContains('ABBREVIATION_EXPANDED', $types);
    }

    public function test_person_like_name_generates_contextual_queries_without_changing_source_name(): void
    {
        $business = new Business([
            'original_name' => 'MUHAMAD AMIN',
            'normalized_name' => 'muhamad amin',
        ]);
        $business->setRelation('sls', new Sls([
            'city_name' => 'Kota Palu',
            'district_name' => 'Palu Timur',
            'village_name' => 'Besusu Barat',
        ]));

        $keywords = $this->generator->keywordsFor($business);
        $keywordsByType = collect($keywords)->keyBy('keyword_type');

        $this->assertSame('MUHAMAD AMIN', $business->original_name);
        $this->assertSame('Muhamad Amin Besusu Barat', $keywordsByType['PERSON_VILLAGE']['keyword']);
        $this->assertSame('Muhamad Amin Palu Timur Kota Palu', $keywordsByType['PERSON_DISTRICT_CITY']['keyword']);
        $this->assertSame('Muhamad Amin usaha Kota Palu', $keywordsByType['PERSON_BUSINESS_CITY']['keyword']);
        $this->assertSame('Muhamad Amin toko Kota Palu', $keywordsByType['PERSON_STORE_CITY']['keyword']);
    }
}
