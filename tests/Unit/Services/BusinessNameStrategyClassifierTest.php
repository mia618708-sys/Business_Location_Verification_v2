<?php

namespace Tests\Unit\Services;

use App\Services\BusinessNameStrategyClassifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BusinessNameStrategyClassifierTest extends TestCase
{
    public static function sourceNames(): array
    {
        return [
            'person-like two words' => ['MUHAMAD AMIN', 'PERSON_LIKE', 'PERSON_NAME_PATTERN'],
            'person-like three words' => ['Nur Ramadhani Putri', 'PERSON_LIKE', 'PERSON_NAME_PATTERN'],
            'business token' => ['KEDAI FITRIANI', 'BUSINESS_LIKE', 'BUSINESS_TOKEN'],
            'legal form' => ['WIRA PRABU, CV', 'BUSINESS_LIKE', 'LEGAL_FORM'],
            'institution token' => ['SMPN 4 BIAU', 'BUSINESS_LIKE', 'INSTITUTION_TOKEN'],
            'ambiguous single token' => ['EVARAMZANA', 'UNKNOWN', 'INSUFFICIENT_PERSON_SIGNAL'],
            'contains number without institution' => ['AMIN 123', 'UNKNOWN', 'NON_PERSON_TOKEN'],
        ];
    }

    #[DataProvider('sourceNames')]
    public function test_classifies_names_conservatively(
        string $name,
        string $expectedStrategy,
        string $expectedReason,
    ): void {
        $result = (new BusinessNameStrategyClassifier)->classify($name);

        $this->assertSame($expectedStrategy, $result['strategy']->value);
        $this->assertSame($expectedReason, $result['reason']);
    }
}
