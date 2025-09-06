<?php

declare(strict_types=1);

namespace Tests\Unit\Cars\Models;

use App\Domain\Cars\Models\CarValueSnapshot;
use App\Domain\Cars\Models\CarTrims;
use Tests\TestCase;

class CarValueSnapshotTest extends TestCase
{
    public function test_fillable_attributes(): void
    {
        $expected = [
            'trim_id',
            'price',
            'mileage',
            'price_lowest',
            'price_lower',
            'price_average',
            'price_high',
            'listing_type',
            'msrp_price',
            'delta_vs_msrp',
        ];

        $snapshot = new CarValueSnapshot();
        $this->assertEquals($expected, $snapshot->getFillable());
    }

    public function test_table_name(): void
    {
        $snapshot = new CarValueSnapshot();
        $this->assertEquals('car_value_snapshot', $snapshot->getTable());
    }

    public function test_casts(): void
    {
        $expected = [
            'id' => 'integer',
            'trim_id' => 'integer',
            'price' => 'integer',
            'mileage' => 'integer',
            'price_lowest' => 'integer',
            'price_lower' => 'integer',
            'price_average' => 'integer',
            'price_high' => 'integer',
            'msrp_price' => 'integer',
            'delta_vs_msrp' => 'integer',
        ];

        $snapshot = new CarValueSnapshot();
        $this->assertEquals($expected, $snapshot->getCasts());
    }

    public function test_can_create_car_value_snapshot(): void
    {
        $data = [
            'trim_id' => 1,
            'price' => 25000,
            'mileage' => 50000,
            'price_lowest' => 20000,
            'price_lower' => 22000,
            'price_average' => 25000,
            'price_high' => 28000,
            'listing_type' => 'used',
            'msrp_price' => 30000,
            'delta_vs_msrp' => -5000,
        ];

        $snapshot = new CarValueSnapshot($data);

        foreach ($data as $key => $value) {
            $this->assertEquals($value, $snapshot->$key);
        }
    }

    public function test_can_update_car_value_snapshot(): void
    {
        $snapshot = new CarValueSnapshot([
            'trim_id' => 1,
            'price' => 25000,
            'mileage' => 50000,
        ]);

        $snapshot->fill([
            'price' => 26000,
            'mileage' => 45000,
        ]);

        $this->assertEquals(26000, $snapshot->price);
        $this->assertEquals(45000, $snapshot->mileage);
        $this->assertEquals(1, $snapshot->trim_id); // unchanged
    }

    public function test_trim_relationship(): void
    {
        $snapshot = new CarValueSnapshot();
        $relation = $snapshot->trim();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $relation);
        $this->assertEquals('trim_id', $relation->getForeignKeyName());
        $this->assertEquals('id', $relation->getOwnerKeyName());
        $this->assertInstanceOf(CarTrims::class, $relation->getRelated());
    }

    public function test_integer_casting(): void
    {
        $snapshot = new CarValueSnapshot([
            'trim_id' => '1',
            'price' => '25000',
            'mileage' => '50000',
            'price_lowest' => '20000',
            'price_lower' => '22000',
            'price_average' => '25000',
            'price_high' => '28000',
            'msrp_price' => '30000',
            'delta_vs_msrp' => '-5000',
        ]);

        $this->assertIsInt($snapshot->trim_id);
        $this->assertIsInt($snapshot->price);
        $this->assertIsInt($snapshot->mileage);
        $this->assertIsInt($snapshot->price_lowest);
        $this->assertIsInt($snapshot->price_lower);
        $this->assertIsInt($snapshot->price_average);
        $this->assertIsInt($snapshot->price_high);
        $this->assertIsInt($snapshot->msrp_price);
        $this->assertIsInt($snapshot->delta_vs_msrp);

        $this->assertEquals(1, $snapshot->trim_id);
        $this->assertEquals(25000, $snapshot->price);
        $this->assertEquals(50000, $snapshot->mileage);
        $this->assertEquals(20000, $snapshot->price_lowest);
        $this->assertEquals(22000, $snapshot->price_lower);
        $this->assertEquals(25000, $snapshot->price_average);
        $this->assertEquals(28000, $snapshot->price_high);
        $this->assertEquals(30000, $snapshot->msrp_price);
        $this->assertEquals(-5000, $snapshot->delta_vs_msrp);
    }

    public function test_can_mass_assign_fillable_attributes(): void
    {
        $data = [
            'trim_id' => 1,
            'price' => 25000,
            'mileage' => 50000,
            'price_lowest' => 20000,
            'price_lower' => 22000,
            'price_average' => 25000,
            'price_high' => 28000,
            'listing_type' => 'used',
            'msrp_price' => 30000,
            'delta_vs_msrp' => -5000,
        ];

        $snapshot = CarValueSnapshot::make($data);

        foreach ($data as $key => $value) {
            $this->assertEquals($value, $snapshot->$key);
        }
    }

    public function test_delta_vs_msrp_calculation_logic(): void
    {
        // Test positive delta (current price above MSRP)
        $snapshot1 = new CarValueSnapshot([
            'price' => 35000,
            'msrp_price' => 30000,
            'delta_vs_msrp' => 5000,
        ]);

        $this->assertEquals(5000, $snapshot1->delta_vs_msrp);

        // Test negative delta (current price below MSRP)
        $snapshot2 = new CarValueSnapshot([
            'price' => 25000,
            'msrp_price' => 30000,
            'delta_vs_msrp' => -5000,
        ]);

        $this->assertEquals(-5000, $snapshot2->delta_vs_msrp);
    }

    public function test_price_range_validation_logic(): void
    {
        $snapshot = new CarValueSnapshot([
            'price_lowest' => 20000,
            'price_lower' => 22000,
            'price_average' => 25000,
            'price_high' => 28000,
        ]);

        // Verify the price hierarchy makes sense
        $this->assertLessThan($snapshot->price_lower, $snapshot->price_lowest);
        $this->assertLessThan($snapshot->price_average, $snapshot->price_lower);
        $this->assertLessThan($snapshot->price_high, $snapshot->price_average);
    }
}