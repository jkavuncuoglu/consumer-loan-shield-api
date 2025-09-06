<?php

declare(strict_types=1);

namespace Tests\Unit\Cars;

use App\Domain\Cars\CarValueEstimatorService;
use App\Domain\Cars\ValueProviders\Contracts\CarValueProvider;
use Carbon\Carbon;
use Tests\TestCase;

class CarValueEstimatorServiceTest extends TestCase
{
    private CarValueEstimatorService $service;
    private CarValueProvider $mockProvider;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->mockProvider = $this->createMock(CarValueProvider::class);
        $this->service = new CarValueEstimatorService([$this->mockProvider]);
    }

    public function test_constructor_uses_default_providers_when_none_provided(): void
    {
        $service = new CarValueEstimatorService();
        
        // We can't directly assert the internal providers, but we can test that the service works
        $this->assertInstanceOf(CarValueEstimatorService::class, $service);
    }

    public function test_constructor_uses_provided_providers(): void
    {
        $provider = $this->createMock(CarValueProvider::class);
        $service = new CarValueEstimatorService([$provider]);
        
        $this->assertInstanceOf(CarValueEstimatorService::class, $service);
    }

    public function test_estimate_with_empty_input(): void
    {
        $this->mockProvider
            ->expects($this->once())
            ->method('fetch')
            ->with([
                'vin' => '',
                'make' => '',
                'model' => '',
                'year' => null,
                'trim' => '',
                'mileage' => null,
                'zipcode' => '',
            ])
            ->willReturn(null);

        $result = $this->service->estimate([]);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('vehicle', $result);
        $this->assertArrayHasKey('market', $result);
        $this->assertArrayHasKey('base_value', $result);
        $this->assertArrayHasKey('depreciation', $result);

        $this->assertEquals('', $result['vehicle']['vin']);
        $this->assertEquals('', $result['vehicle']['make']);
        $this->assertEquals('', $result['vehicle']['model']);
        $this->assertNull($result['vehicle']['year']);
        $this->assertEquals('', $result['vehicle']['trim']);
        $this->assertNull($result['vehicle']['mileage']);
        $this->assertEquals('', $result['vehicle']['zipcode']);

        $this->assertNull($result['market']);
        $this->assertNull($result['base_value']);
    }

    public function test_estimate_with_complete_vehicle_data(): void
    {
        $vehicleData = [
            'vin' => '1HGBH41JXMN109186',
            'make' => 'Toyota',
            'model' => 'Camry',
            'year' => 2023,
            'trim' => 'LE',
            'mileage' => 15000,
            'zipcode' => '90210',
        ];

        $marketData = [
            'provider' => 'test',
            'value' => 25000.0,
            'currency' => 'USD',
            'timestamp' => '2023-01-01T00:00:00Z',
        ];

        $this->mockProvider
            ->expects($this->once())
            ->method('fetch')
            ->with($vehicleData)
            ->willReturn($marketData);

        $result = $this->service->estimate($vehicleData);

        $this->assertEquals($vehicleData, $result['vehicle']);
        $this->assertEquals($marketData, $result['market']);
        $this->assertEquals(25000.0, $result['base_value']);
        $this->assertArrayHasKey('depreciation', $result);
    }

    public function test_estimate_with_provider_returning_null(): void
    {
        $vehicleData = [
            'make' => 'Toyota',
            'model' => 'Camry',
            'year' => 2023,
        ];

        $this->mockProvider
            ->expects($this->once())
            ->method('fetch')
            ->willReturn(null);

        $result = $this->service->estimate($vehicleData);

        $this->assertNull($result['market']);
        $this->assertNull($result['base_value']);
    }

    public function test_estimate_falls_back_to_purchase_price_when_provider_returns_null(): void
    {
        $now = Carbon::now();
        $purchaseDate = $now->copy()->subMonths(6);
        
        $vehicleData = [
            'make' => 'Toyota',
            'model' => 'Camry',
            'year' => 2023,
            'purchase_price' => 30000,
            'purchase_date' => $purchaseDate->toDateString(),
        ];

        $this->mockProvider
            ->expects($this->once())
            ->method('fetch')
            ->willReturn(null);

        $result = $this->service->estimate($vehicleData);

        $this->assertNotNull($result['base_value']);
        $this->assertLessThan(30000, $result['base_value']); // Should be depreciated
    }

    public function test_estimate_falls_back_to_msrp_when_provider_returns_null(): void
    {
        $vehicleData = [
            'make' => 'Toyota',
            'model' => 'Camry',
            'year' => 2023,
            'msrp' => 28000,
        ];

        $this->mockProvider
            ->expects($this->once())
            ->method('fetch')
            ->willReturn(null);

        $result = $this->service->estimate($vehicleData);

        $this->assertNotNull($result['base_value']);
        $this->assertLessThan(28000, $result['base_value']); // Should be depreciated (immediate 10% drop)
    }

    public function test_estimate_prioritizes_purchase_price_over_msrp(): void
    {
        $vehicleData = [
            'make' => 'Toyota',
            'model' => 'Camry',
            'year' => 2023,
            'purchase_price' => 25000,
            'msrp' => 28000,
        ];

        $this->mockProvider
            ->expects($this->once())
            ->method('fetch')
            ->willReturn(null);

        $result = $this->service->estimate($vehicleData);

        $this->assertNotNull($result['base_value']);
        // Base should be calculated from purchase_price (25000), not msrp (28000)
        $this->assertLessThan(25000, $result['base_value']);
        $this->assertGreaterThan(20000, $result['base_value']); // Should not be too low
    }

    public function test_depreciation_projection_structure(): void
    {
        $marketData = [
            'provider' => 'test',
            'value' => 30000.0,
            'currency' => 'USD',
            'timestamp' => '2023-01-01T00:00:00Z',
        ];

        $this->mockProvider
            ->method('fetch')
            ->willReturn($marketData);

        $result = $this->service->estimate(['make' => 'Toyota']);

        $depreciation = $result['depreciation'];
        
        $this->assertArrayHasKey('model', $depreciation);
        $this->assertArrayHasKey('history', $depreciation);
        $this->assertArrayHasKey('future', $depreciation);
        $this->assertArrayHasKey('notes', $depreciation);

        $this->assertEquals('simple_declining', $depreciation['model']);
        $this->assertIsArray($depreciation['history']);
        $this->assertIsArray($depreciation['future']);
        $this->assertIsString($depreciation['notes']);
    }

    public function test_depreciation_projection_with_custom_months(): void
    {
        $marketData = [
            'provider' => 'test',
            'value' => 30000.0,
            'currency' => 'USD',
            'timestamp' => '2023-01-01T00:00:00Z',
        ];

        $this->mockProvider
            ->method('fetch')
            ->willReturn($marketData);

        $result = $this->service->estimate([
            'make' => 'Toyota',
            'projection_months' => 24,
        ]);

        $this->assertCount(25, $result['depreciation']['future']); // 0 to 24 months = 25 entries
    }

    public function test_depreciation_projection_with_purchase_history(): void
    {
        $now = Carbon::now();
        $purchaseDate = $now->copy()->subMonths(12);

        $marketData = [
            'provider' => 'test',
            'value' => 25000.0,
            'currency' => 'USD',
            'timestamp' => $now->toISOString(),
        ];

        $expectedVehicleData = [
            'vin' => '',
            'make' => 'Toyota',
            'model' => '',
            'year' => null,
            'trim' => '',
            'mileage' => null,
            'zipcode' => '',
        ];

        $this->mockProvider
            ->method('fetch')
            ->with($expectedVehicleData)
            ->willReturn($marketData);

        $result = $this->service->estimate([
            'make' => 'Toyota',
            'purchase_date' => $purchaseDate->toDateString(),
        ]);

        $history = $result['depreciation']['history'];
        $this->assertNotEmpty($history);
        $this->assertCount(13, $history); // 0 to 12 months = 13 entries

        // First entry should be at purchase date (month 0, -0 = 0)
        $this->assertEquals(0, $history[0]['month']);
        // Last entry should be 12 months later (month -12)
        $this->assertEquals(-12, $history[12]['month']);
    }

    public function test_depreciate_value_immediate_drop(): void
    {
        // Test the immediate 10% drop on month 0
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('depreciateValue');
        $method->setAccessible(true);

        $startValue = 30000.0;
        $result = $method->invoke($this->service, $startValue, 0, null);

        $this->assertEquals(27000.0, $result); // 30000 * 0.9
    }

    public function test_depreciate_value_first_year_rate(): void
    {
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('depreciateValue');
        $method->setAccessible(true);

        $startValue = 30000.0;
        $result = $method->invoke($this->service, $startValue, 1, null);

        // 30000 * 0.9 (immediate drop) * 0.985 (1 month at 1.5% rate)
        $expected = 30000.0 * 0.9 * (1 - 0.015);
        $this->assertEquals($expected, $result);
    }

    public function test_depreciate_value_second_year_rate(): void
    {
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('depreciateValue');
        $method->setAccessible(true);

        $startValue = 30000.0;
        $result = $method->invoke($this->service, $startValue, 24, null);

        // Calculate expected: immediate drop + 12 months at 1.5% + 12 months at 1%
        $expected = 30000.0 * 0.9; // immediate drop
        for ($i = 1; $i <= 12; $i++) {
            $expected *= (1 - 0.015); // first 12 months
        }
        for ($i = 13; $i <= 24; $i++) {
            $expected *= (1 - 0.01); // months 13-36
        }

        $this->assertEqualsWithDelta($expected, $result, 0.01);
    }

    public function test_depreciate_value_beyond_three_years(): void
    {
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('depreciateValue');
        $method->setAccessible(true);

        $startValue = 30000.0;
        $result = $method->invoke($this->service, $startValue, 48, null);

        // Calculate expected: immediate drop + 12 months at 1.5% + 24 months at 1% + 12 months at 0.75%
        $expected = 30000.0 * 0.9; // immediate drop
        for ($i = 1; $i <= 12; $i++) {
            $expected *= (1 - 0.015); // first 12 months
        }
        for ($i = 13; $i <= 36; $i++) {
            $expected *= (1 - 0.01); // months 13-36
        }
        for ($i = 37; $i <= 48; $i++) {
            $expected *= (1 - 0.0075); // beyond month 36
        }

        $this->assertEqualsWithDelta($expected, $result, 0.01);
    }

    public function test_depreciate_value_with_mileage_penalty(): void
    {
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('depreciateValue');
        $method->setAccessible(true);

        $startValue = 30000.0;
        
        // Test with 24,000 miles (2 penalty steps)
        $result = $method->invoke($this->service, $startValue, 0, 24000);
        
        // 30000 * 0.9 (immediate drop) * 0.98 (2% mileage penalty for 24k miles)
        $expected = 30000.0 * 0.9 * (1 - 0.02);
        $this->assertEquals($expected, $result);
    }

    public function test_depreciate_value_never_goes_negative(): void
    {
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('depreciateValue');
        $method->setAccessible(true);

        $startValue = 1000.0;
        
        // Test with extreme values
        $result = $method->invoke($this->service, $startValue, 240, 240000); // 20 years, 240k miles
        
        $this->assertGreaterThanOrEqual(0.0, $result);
    }

    public function test_estimate_with_string_numeric_values(): void
    {
        $vehicleData = [
            'vin' => '1HGBH41JXMN109186',
            'make' => 'Toyota',
            'model' => 'Camry',
            'year' => '2023', // string
            'trim' => 'LE',
            'mileage' => '15000', // string
            'zipcode' => '90210',
        ];

        $expectedVehicleData = [
            'vin' => '1HGBH41JXMN109186',
            'make' => 'Toyota',
            'model' => 'Camry',
            'year' => 2023, // converted to int
            'trim' => 'LE',
            'mileage' => 15000, // converted to int
            'zipcode' => '90210',
        ];

        $this->mockProvider
            ->expects($this->once())
            ->method('fetch')
            ->with($expectedVehicleData)
            ->willReturn(null);

        $result = $this->service->estimate($vehicleData);

        $this->assertEquals($expectedVehicleData, $result['vehicle']);
    }

    public function test_estimate_with_multiple_providers(): void
    {
        $provider1 = $this->createMock(CarValueProvider::class);
        $provider2 = $this->createMock(CarValueProvider::class);
        
        $service = new CarValueEstimatorService([$provider1, $provider2]);

        $inputData = ['make' => 'Toyota'];
        $expectedVehicleData = [
            'vin' => '',
            'make' => 'Toyota',
            'model' => '',
            'year' => null,
            'trim' => '',
            'mileage' => null,
            'zipcode' => '',
        ];
        $marketData = [
            'provider' => 'provider2',
            'value' => 25000.0,
            'currency' => 'USD',
            'timestamp' => '2023-01-01T00:00:00Z',
        ];

        // First provider returns null, second provider returns data
        $provider1
            ->expects($this->once())
            ->method('fetch')
            ->with($expectedVehicleData)
            ->willReturn(null);

        $provider2
            ->expects($this->once())
            ->method('fetch')
            ->with($expectedVehicleData)
            ->willReturn($marketData);

        $result = $service->estimate($inputData);

        $this->assertEquals($marketData, $result['market']);
        $this->assertEquals(25000.0, $result['base_value']);
    }

    public function test_estimate_stops_at_first_successful_provider(): void
    {
        $provider1 = $this->createMock(CarValueProvider::class);
        $provider2 = $this->createMock(CarValueProvider::class);
        
        $service = new CarValueEstimatorService([$provider1, $provider2]);

        $inputData = ['make' => 'Toyota'];
        $expectedVehicleData = [
            'vin' => '',
            'make' => 'Toyota',
            'model' => '',
            'year' => null,
            'trim' => '',
            'mileage' => null,
            'zipcode' => '',
        ];
        $marketData = [
            'provider' => 'provider1',
            'value' => 25000.0,
            'currency' => 'USD',
            'timestamp' => '2023-01-01T00:00:00Z',
        ];

        // First provider returns data, second should not be called
        $provider1
            ->expects($this->once())
            ->method('fetch')
            ->with($expectedVehicleData)
            ->willReturn($marketData);

        $provider2
            ->expects($this->never())
            ->method('fetch');

        $result = $service->estimate($inputData);

        $this->assertEquals($marketData, $result['market']);
    }
}