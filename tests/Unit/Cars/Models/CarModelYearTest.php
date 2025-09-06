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

class CarModelYearTest extends TestCase
{
    use RefreshDatabase;

    public function test_fillable_attributes(): void
    {
        $carModelYear = new CarModelYear();

        $expectedFillable = [
            'model_id',
            'year',
        ];

        $this->assertEquals($expectedFillable, $carModelYear->getFillable());
    }

    public function test_table_name(): void
    {
        $carModelYear = new CarModelYear();

        $this->assertEquals('car_model_years', $carModelYear->getTable());
    }

    public function test_casts(): void
    {
        $carModelYear = new CarModelYear();

        $expectedCasts = [
            'id' => 'integer',
            'model_id' => 'integer',
            'year' => 'integer',
        ];

        $this->assertEquals($expectedCasts, $carModelYear->getCasts());
    }

    public function test_can_create_car_model_year(): void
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

        $this->assertInstanceOf(CarModelYear::class, $carModelYear);
        $this->assertEquals($carModel->id, $carModelYear->model_id);
        $this->assertEquals(2023, $carModelYear->year);

        $this->assertDatabaseHas('car_model_years', [
            'model_id' => $carModel->id,
            'year' => 2023,
        ]);
    }

    public function test_can_update_car_model_year(): void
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
            'year' => 2022,
        ]);

        $carModelYear->update([
            'year' => 2023,
        ]);

        $this->assertEquals(2023, $carModelYear->year);
        $this->assertEquals($carModel->id, $carModelYear->model_id);
    }

    public function test_model_relationship(): void
    {
        $carModelYear = new CarModelYear();

        $relation = $carModelYear->model();

        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertEquals('model_id', $relation->getForeignKeyName());
        $this->assertInstanceOf(CarModel::class, $relation->getRelated());
    }

    public function test_model_relationship_functionality(): void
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

        $this->assertInstanceOf(CarModel::class, $carModelYear->model);
        $this->assertEquals('F-150', $carModelYear->model->name);
        $this->assertEquals($carModel->id, $carModelYear->model->id);
    }

    public function test_trims_relationship(): void
    {
        $carModelYear = new CarModelYear();

        $relation = $carModelYear->trims();

        $this->assertInstanceOf(HasMany::class, $relation);
        $this->assertEquals('model_year_id', $relation->getForeignKeyName());
        $this->assertInstanceOf(CarTrims::class, $relation->getRelated());
    }

    public function test_trims_relationship_functionality(): void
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

        // Create related trims
        $carModelYear->trims()->create(['name' => 'Base']);
        $carModelYear->trims()->create(['name' => 'Sport']);

        $this->assertCount(2, $carModelYear->trims);
        $this->assertEquals('Base', $carModelYear->trims->first()->name);
        $this->assertEquals('Sport', $carModelYear->trims->last()->name);
    }

    public function test_id_model_id_and_year_are_cast_to_integer(): void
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

        $this->assertIsInt($carModelYear->id);
        $this->assertIsInt($carModelYear->model_id);
        $this->assertIsInt($carModelYear->year);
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

        $attributes = [
            'model_id' => $carModel->id,
            'year' => 2023,
        ];

        $carModelYear = new CarModelYear($attributes);

        $this->assertEquals($carModel->id, $carModelYear->model_id);
        $this->assertEquals(2023, $carModelYear->year);
    }

    public function test_timestamps_are_automatically_managed(): void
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

        $this->assertNotNull($carModelYear->created_at);
        $this->assertNotNull($carModelYear->updated_at);
        $this->assertEquals($carModelYear->created_at, $carModelYear->updated_at);

        sleep(1);
        $carModelYear->touch();

        $this->assertGreaterThan($carModelYear->created_at, $carModelYear->updated_at);
    }

    public function test_can_find_car_model_years_by_year(): void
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

        CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2022,
        ]);

        CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2023,
        ]);

        $modelYears = CarModelYear::where('year', 2023)->get();

        $this->assertCount(1, $modelYears);
        $this->assertEquals(2023, $modelYears->first()->year);
    }

    public function test_can_find_car_model_years_by_model(): void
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

        CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2022,
        ]);

        CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2023,
        ]);

        $modelYears = CarModelYear::where('model_id', $carModel->id)->get();

        $this->assertCount(2, $modelYears);
        $this->assertEquals(2022, $modelYears->first()->year);
        $this->assertEquals(2023, $modelYears->last()->year);
    }

    public function test_can_delete_car_model_year(): void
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

        $id = $carModelYear->id;
        $carModelYear->delete();

        $this->assertDatabaseMissing('car_model_years', ['id' => $id]);
    }

    public function test_unique_constraint_model_id_and_year(): void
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

        CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2023,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        // This should fail due to unique constraint
        CarModelYear::create([
            'model_id' => $carModel->id,
            'year' => 2023,
        ]);
    }
}