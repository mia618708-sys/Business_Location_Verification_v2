<?php

namespace Tests\Unit\Services;

use App\Services\VerifiedAddressPrefillService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VerifiedAddressPrefillServiceTest extends TestCase
{
    #[DataProvider('addressProvider')]
    public function test_extracts_only_explicit_street_and_lane_segments(
        ?string $address,
        ?string $expectedAddress,
        ?string $expectedStreet,
        ?string $expectedLane,
    ): void {
        $result = (new VerifiedAddressPrefillService)->fromAddress($address);

        $this->assertSame($expectedAddress, $result['address']);
        $this->assertSame($expectedStreet, $result['street']);
        $this->assertSame($expectedLane, $result['lane']);
    }

    public static function addressProvider(): array
    {
        return [
            'abbreviated street and lane' => [
                'Jl. Sriwijaya, Lrg. Bakso, Besusu Barat',
                'Jl. Sriwijaya, Lrg. Bakso, Besusu Barat',
                'Jl. Sriwijaya',
                'Lrg. Bakso',
            ],
            'full street and gang' => [
                'Jalan Kimaja, Gang Melati, Kota Palu',
                'Jalan Kimaja, Gang Melati, Kota Palu',
                'Jalan Kimaja',
                'Gang Melati',
            ],
            'no guessed component' => [
                'Besusu Barat, Kota Palu',
                'Besusu Barat, Kota Palu',
                null,
                null,
            ],
            'empty address' => [null, null, null, null],
            'whitespace address' => ['   ', null, null, null],
        ];
    }
}
