<?php

declare(strict_types=1);

namespace Tests\Unit\Cars\Models;

use App\Domains\Cars\Models\CarMake;
use App\Domains\Cars\Models\CarModel;
use App\Domains\Cars\Models\CarModelYear;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_fillable_attributes(): void
    {
        $carModel = new CarModel();

        $expectedFillable = [
            'make_id',
            'name',
            'slug',
        ];

        $this->assertEquals($expectedFillable, $carModel->getFillable());
    }

    public function test_table_name(): void
    {
        $carModel = new CarModel();

        $this->assertEquals('car_models', $carModel->getTable());
    }

    public function test_casts(): void
    {
        $carModel = new CarModel();

        $expectedCasts = [
            'id' => 'integer',
            'make_id' => 'integer',
        ];

        $this->assertEquals($expectedCasts, $carModel->getCasts());
    }

    public function test_can_create_car_model(): void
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

        $this->assertInstanceOf(CarModel::class, $carModel);
        $this->assertEquals($carMake->id, $carModel->make_id);
        $this->assertEquals('Camry', $carModel->name);
        $this->assertEquals('camry', $carModel->slug);

        $this->assertDatabaseHas('car_models', [
            'make_id' => $carMake->id,
            'name' => 'Camry',
            'slug' => 'camry',
        ]);
    }

    public function test_can_update_car_model(): void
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

        $carModel->update([
            'name' => 'Civic Sedan',
            'slug' => 'civic-sedan',
        ]);

        $this->assertEquals('Civic Sedan', $carModel->name);
        $this->assertEquals('civic-sedan', $carModel->slug);
    }

    public function test_make_relationship(): void
    {
        $carModel = new CarModel();

        $relation = $carModel->make();

        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertEquals('make_id', $relation->getForeignKeyName());
        $this->assertInstanceOf(CarMake::class, $relation->getRelated());
    }

    public function test_make_relationship_functionality(): void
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

        $this->assertInstanceOf(CarMake::class, $carModel->make);
        $this->assertEquals('Ford', $carModel->make->name);
        $this->assertEquals($carMake->id, $carModel->make->id);
    }

    public function test_years_relationship(): void
    {
        $carModel = new CarModel();

        $relation = $carModel->years();

        $this->assertInstanceOf(HasMany::class, $relation);
        $this->assertEquals('model_id', $relation->getForeignKeyName());
        $this->assertInstanceOf(CarModelYear::class, $relation->getRelated());
    }

    public function test_years_relationship_functionality(): void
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

        // Create related model years
        $carModel->years()->create(['year' => 2020]);
        $carModel->years()->create(['year' => 2021]);

        $this->assertCount(2, $carModel->years);
        $this->assertEquals(2020, $carModel->years->first()->year);
        $this->assertEquals(2021, $carModel->years->last()->year);
    }

    public function test_id_and_make_id_are_cast_to_integer(): void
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

        $this->assertIsInt($carModel->id);
        $this->assertIsInt($carModel->make_id);
    }

    public function test_can_mass_assign_fillable_attributes(): void
    {
        $carMake = CarMake::create([
            'name' => 'Mercedes-Benz',
            'slug' => 'mercedes-benz',
        ]);

        $attributes = [
            'make_id' => $carMake->id,
            'name' => 'C-Class',
            'slug' => 'c-class',
        ];

        $carModel = new CarModel($attributes);

        $this->assertEquals($carMake->id, $carModel->make_id);
        $this->assertEquals('C-Class', $carModel->name);
        $this->assertEquals('c-class', $carModel->slug);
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

        $this->assertNotNull($carModel->created_at);
        $this->assertNotNull($carModel->updated_at);
        $this->assertEquals($carModel->created_at, $carModel->updated_at);

        sleep(1);
        $carModel->touch();

        $this->assertGreaterThan($carModel->created_at, $carModel->updated_at);
    }

    public function test_can_find_car_model_by_slug(): void
    {
        $carMake = CarMake::create([
            'name' => 'Subaru',
            'slug' => 'subaru',
        ]);

        CarModel::create([
            'make_id' => $carMake->id,
            'name' => 'Outback',
            'slug' => 'outback',
        ]);

        $carModel = CarModel::where('slug', 'outback')->first();

        $this->assertInstanceOf(CarModel::class, $carModel);
        $this->assertEquals('Outback', $carModel->name);
    }

    public function test_can_find_car_models_by_make(): void
    {
        $carMake = CarMake::create([
            'name' => 'Mazda',
            'slug' => 'mazda',
        ]);

        CarModel::create([
            'make_id' => $carMake->id,
            'name' => 'CX-5',
            'slug' => 'cx-5',
        ]);

        CarModel::create([
            'make_id' => $carMake->id,
            'name' => 'Mazda3',
            'slug' => 'mazda3',
        ]);

        $models = CarModel::where('make_id', $carMake->id)->get();

        $this->assertCount(2, $models);
        $this->assertEquals('CX-5', $models->first()->name);
        $this->assertEquals('Mazda3', $models->last()->name);
    }

    public function test_can_delete_car_model(): void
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

        $id = $carModel->id;
        $carModel->delete();

        $this->assertDatabaseMissing('car_models', ['id' => $id]);
    }
}