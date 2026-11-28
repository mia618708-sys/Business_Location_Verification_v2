<?php

namespace Tests\Unit\Services;

use App\Services\BusinessNameNormalizer;
use PHPUnit\Framework\TestCase;

class BusinessNameNormalizerTest extends TestCase
{
    protected BusinessNameNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->normalizer = new BusinessNameNormalizer;
    }

    public function test_normalizes_punctuation_and_case(): void
    {
        $this->assertEquals('pt palu graha sejahtera', $this->normalizer->normalize('PT. PALU GRAHA SEJAHTERA'));
        $this->assertEquals('kaili jaya buol', $this->normalizer->normalize('KAILI JAYA BUOL, PT'));
        $this->assertEquals('surya wisata mandiri', $this->normalizer->normalize('SURYA WISATA MANDIRI, PT'));
    }

    public function test_replaces_ampersand_with_dan(): void
    {
        $this->assertEquals('toko mawar dan melati', $this->normalizer->normalize('Toko Mawar & Melati'));
    }

    public function test_strips_legal_form_for_core_comparison(): void
    {
        $this->assertEquals('palu graha sejahtera', $this->normalizer->stripLegalForm('PT. PALU GRAHA SEJAHTERA'));
        $this->assertEquals('al misbah melati', $this->normalizer->stripLegalForm('TK AL-MISBAH MELATI'));
        $this->assertEquals('8 lakea', $this->normalizer->stripLegalForm('SDN 8 LAKEA'));
    }
}
