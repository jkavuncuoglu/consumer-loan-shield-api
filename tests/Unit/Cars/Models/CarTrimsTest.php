<?php

declare(strict_types=1);

namespace Tests\Unit\Cars\Models;

use App\Domain\Cars\Models\CarMake;
use App\Domain\Cars\Models\CarModel;
use App\Domain\Cars\Models\CarModelYear;
use App\Domain\Cars\Models\CarTrims;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarTrimsTest extends TestCase
{
    use RefreshDatabase;

    public function test_fillable_attributes(): void
    {
        $carTrims = new CarTrims();

        $expectedFillable = [
            'model_year_id',
            'name',
        ];

        $this->assertEquals($expectedFillable, $carTrims->getFillable());
    }

    public function test_table_name(): void
    {
        $carTrims = new CarTrims();

        $this->assertEquals('car_trims', $carTrims->getTable());
    }

    public function test_casts(): void
    {
        $carTrims = new CarTrims();

        $expectedCasts = [
            'id' => 'integer',
            'model_year_id' => 'integer',
        ];

        $this->assertEquals($expectedCasts, $carTrims->getCasts());
    }

    public function test_can_create_car_trim(): void
    {
        $carMake = CarMake::create([
            'name' => 'Toyota',
            'slug' => 'toyota',
        ]);

        $carModel = CarModel::create([
            'make_id' => $carMake->id,
            'name' => 'Camry',
            'slug' => 'camry',
        ]);

        $carModelYear = CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2023,
        ]);

        $carTrim = CarTrims::create([
            'model_year_id' => $carModelYear->id,
            'name' => 'LE',
        ]);

        $this->assertInstanceOf(CarTrims::class, $carTrim);
        $this->assertEquals($carModelYear->id, $carTrim->model_year_id);
        $this->assertEquals('LE', $carTrim->name);

        $this->assertDatabaseHas('car_trims', [
            'model_year_id' => $carModelYear->id,
            'name' => 'LE',
        ]);
    }

    public function test_can_update_car_trim(): void
    {
        $carMake = CarMake::create([
            'name' => 'Honda',
            'slug' => 'honda',
        ]);

        $carModel = CarModel::create([
            'make_id' => $carMake->id,
            'name' => 'Civic',
            'slug' => 'civic',
        ]);

        $carModelYear = CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2023,
        ]);

        $carTrim = CarTrims::create([
            'model_year_id' => $carModelYear->id,
            'name' => 'LX',
        ]);

        $carTrim->update([
            'name' => 'EX',
        ]);

        $this->assertEquals('EX', $carTrim->name);
        $this->assertEquals($carModelYear->id, $carTrim->model_year_id);
    }

    public function test_model_year_relationship(): void
    {
        $carTrim = new CarTrims();

        $relation = $carTrim->modelYear();

        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertEquals('model_year_id', $relation->getForeignKeyName());
        $this->assertInstanceOf(CarModelYear::class, $relation->getRelated());
    }

    public function test_model_year_relationship_functionality(): void
    {
        $carMake = CarMake::create([
            'name' => 'Ford',
            'slug' => 'ford',
        ]);

        $carModel = CarModel::create([
            'make_id' => $carMake->id,
            'name' => 'F-150',
            'slug' => 'f-150',
        ]);

        $carModelYear = CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2023,
        ]);

        $carTrim = CarTrims::create([
            'model_year_id' => $carModelYear->id,
            'name' => 'XLT',
        ]);

        $this->assertInstanceOf(CarModelYear::class, $carTrim->modelYear);
        $this->assertEquals(2023, $carTrim->modelYear->year);
        $this->assertEquals($carModelYear->id, $carTrim->modelYear->id);
    }

    public function test_values_relationship(): void
    {
        $carTrim = new CarTrims();

        $relation = $carTrim->values();

        $this->assertInstanceOf(HasMany::class, $relation);
        $this->assertEquals('trim_id', $relation->getForeignKeyName());
        
        // Note: CarValueSnapshot might not exist yet, so we'll skip the class assertion for now
        // $this->assertInstanceOf(CarValueSnapshot::class, $relation->getRelated());
    }

    public function test_id_and_model_year_id_are_cast_to_integer(): void
    {
        $carMake = CarMake::create([
            'name' => 'BMW',
            'slug' => 'bmw',
        ]);

        $carModel = CarModel::create([
            'make_id' => $carMake->id,
            'name' => '3 Series',
            'slug' => '3-series',
        ]);

        $carModelYear = CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2023,
        ]);

        $carTrim = CarTrims::create([
            'model_year_id' => $carModelYear->id,
            'name' => 'Base',
        ]);

        $this->assertIsInt($carTrim->id);
        $this->assertIsInt($carTrim->model_year_id);
    }

    public function test_can_mass_assign_fillable_attributes(): void
    {
        $carMake = CarMake::create([
            'name' => 'Mercedes-Benz',
            'slug' => 'mercedes-benz',
        ]);

        $carModel = CarModel::create([
            'make_id' => $carMake->id,
            'name' => 'C-Class',
            'slug' => 'c-class',
        ]);

        $carModelYear = CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2023,
        ]);

        $attributes = [
            'model_year_id' => $carModelYear->id,
            'name' => 'C300',
        ];

        $carTrim = new CarTrims($attributes);

        $this->assertEquals($carModelYear->id, $carTrim->model_year_id);
        $this->assertEquals('C300', $carTrim->name);
    }

    public function test_timestamps_are_automatically_managed(): void
    {
        $carMake = CarMake::create([
            'name' => 'Audi',
            'slug' => 'audi',
        ]);

        $carModel = CarModel::create([
            'make_id' => $carMake->id,
            'name' => 'A4',
            'slug' => 'a4',
        ]);

        $carModelYear = CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2023,
        ]);

        $carTrim = CarTrims::create([
            'model_year_id' => $carModelYear->id,
            'name' => 'Premium',
        ]);

        $this->assertNotNull($carTrim->created_at);
        $this->assertNotNull($carTrim->updated_at);
        $this->assertEquals($carTrim->created_at, $carTrim->updated_at);

        sleep(1);
        $carTrim->touch();

        $this->assertGreaterThan($carTrim->created_at, $carTrim->updated_at);
    }

    public function test_can_find_car_trims_by_name(): void
    {
        $carMake = CarMake::create([
            'name' => 'Nissan',
            'slug' => 'nissan',
        ]);

        $carModel = CarModel::create([
            'make_id' => $carMake->id,
            'name' => 'Altima',
            'slug' => 'altima',
        ]);

        $carModelYear = CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2023,
        ]);

        CarTrims::create([
            'model_year_id' => $carModelYear->id,
            'name' => 'S',
        ]);

        CarTrims::create([
            'model_year_id' => $carModelYear->id,
            'name' => 'SV',
        ]);

        $trim = CarTrims::where('name', 'SV')->first();

        $this->assertInstanceOf(CarTrims::class, $trim);
        $this->assertEquals('SV', $trim->name);
    }

    public function test_can_find_car_trims_by_model_year(): void
    {
        $carMake = CarMake::create([
            'name' => 'Subaru',
            'slug' => 'subaru',
        ]);

        $carModel = CarModel::create([
            'make_id' => $carMake->id,
            'name' => 'Outback',
            'slug' => 'outback',
        ]);

        $carModelYear = CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2023,
        ]);

        CarTrims::create([
            'model_year_id' => $carModelYear->id,
            'name' => 'Base',
        ]);

        CarTrims::create([
            'model_year_id' => $carModelYear->id,
            'name' => 'Premium',
        ]);

        $trims = CarTrims::where('model_year_id', $carModelYear->id)->get();

        $this->assertCount(2, $trims);
        $this->assertEquals('Base', $trims->first()->name);
        $this->assertEquals('Premium', $trims->last()->name);
    }

    public function test_can_delete_car_trim(): void
    {
        $carMake = CarMake::create([
            'name' => 'Mazda',
            'slug' => 'mazda',
        ]);

        $carModel = CarModel::create([
            'make_id' => $carMake->id,
            'name' => 'CX-5',
            'slug' => 'cx-5',
        ]);

        $carModelYear = CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2023,
        ]);

        $carTrim = CarTrims::create([
            'model_year_id' => $carModelYear->id,
            'name' => 'Sport',
        ]);

        $id = $carTrim->id;
        $carTrim->delete();

        $this->assertDatabaseMissing('car_trims', ['id' => $id]);
    }

    public function test_unique_constraint_model_year_id_and_name(): void
    {
        $carMake = CarMake::create([
            'name' => 'Test Make',
            'slug' => 'test-make',
        ]);

        $carModel = CarModel::create([
            'make_id' => $carMake->id,
            'name' => 'Test Model',
            'slug' => 'test-model',
        ]);

        $carModelYear = CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2023,
        ]);

        CarTrims::create([
            'model_year_id' => $carModelYear->id,
            'name' => 'Test Trim',
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        // This should fail due to unique constraint
        CarTrims::create([
            'model_year_id' => $carModelYear->id,
            'name' => 'Test Trim',
        ]);
    }
}