<?php

namespace Tests\Feature;

use App\Domains\Cars\CarValueEstimatorService;
use App\Domains\Cars\ValueProviders\Contracts\CarValueProvider;
use Tests\TestCase;

class CarValueEstimatorTest extends TestCase
{
    public function test_depreciation_projection_works_with_fallback(): void
    {
        // Provider that returns null to force fallback
        $nullProvider = new class () implements CarValueProvider {
            public function fetch(array $query): ?array
            {
                return null;
            }
        };
        $service = new CarValueEstimatorService([$nullProvider]);

        $result = $service->estimate([
            'make' => 'Toyota',
            'model' => 'Camry',
            'year' => 2021,
            'mileage' => 24000,
            'purchase_price' => 30000,
            'purchase_date' => now()->subMonths(12)->toDateString(),
            'projection_months' => 12,
        ]);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('depreciation', $result);
        $this->assertNotEmpty($result['depreciation']['future']);
        $this->assertNotNull($result['base_value']);
    }

    public function test_uses_first_available_provider(): void
    {
        $p1 = new class () implements CarValueProvider {
            public function fetch(array $query): ?array
            {
                return null;
            }
        };
        $p2 = new class () implements CarValueProvider {
            public function fetch(array $query): ?array
            {
                return [
                    'provider' => 'mock', 'value' => 12345.67, 'currency' => 'USD', 'timestamp' => now()->toIso8601String(),
                ];
            }
        };
        $service = new CarValueEstimatorService([$p1, $p2]);

        $result = $service->estimate([
            'make' => 'Honda', 'model' => 'Civic', 'year' => 2020,
        ]);

        $this->assertEquals(12345.67, $result['market']['value']);
        $this->assertEquals('mock', $result['market']['provider']);
    }
}
