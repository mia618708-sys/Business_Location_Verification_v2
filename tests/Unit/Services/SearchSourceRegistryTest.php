<?php

namespace Tests\Unit\Services;

use App\Services\SearchSourceRegistry;
use PHPUnit\Framework\TestCase;

class SearchSourceRegistryTest extends TestCase
{
    public function test_returns_auditable_metadata_for_registered_sources(): void
    {
        $registry = new SearchSourceRegistry;

        $browserSource = $registry->describe('browser_assistant');
        $fakeSource = $registry->describe('fake');

        $this->assertSame('Google Maps — Browser Assistant', $browserSource['label']);
        $this->assertSame('browser_assisted_capture', $browserSource['access_mode']);
        $this->assertTrue($browserSource['production_selectable']);
        $this->assertFalse($fakeSource['production_selectable']);
    }

    public function test_unknown_source_is_not_selectable_in_production(): void
    {
        $source = (new SearchSourceRegistry)->describe('unregistered_platform');

        $this->assertSame('unregistered_platform', $source['key']);
        $this->assertSame('Sumber Tidak Terdaftar', $source['label']);
        $this->assertFalse($source['production_selectable']);
    }
}
