<?php

declare(strict_types=1);

namespace Tests\Unit\Cars\Models;

use App\Domain\Cars\Models\CarMake;
use App\Domain\Cars\Models\CarModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarMakeTest extends TestCase
{
    use RefreshDatabase;

    public function test_fillable_attributes(): void
    {
        $carMake = new CarMake();

        $expectedFillable = [
            'name',
            'slug',
        ];

        $this->assertEquals($expectedFillable, $carMake->getFillable());
    }

    public function test_table_name(): void
    {
        $carMake = new CarMake();

        $this->assertEquals('car_makes', $carMake->getTable());
    }

    public function test_casts(): void
    {
        $carMake = new CarMake();

        $expectedCasts = [
            'id' => 'integer',
        ];

        $this->assertEquals($expectedCasts, $carMake->getCasts());
    }

    public function test_can_create_car_make(): void
    {
        $carMake = CarMake::create([
            'name' => 'Toyota',
            'slug' => 'toyota',
        ]);

        $this->assertInstanceOf(CarMake::class, $carMake);
        $this->assertEquals('Toyota', $carMake->name);
        $this->assertEquals('toyota', $carMake->slug);
        $this->assertDatabaseHas('car_makes', [
            'name' => 'Toyota',
            'slug' => 'toyota',
        ]);
    }

    public function test_can_update_car_make(): void
    {
        $carMake = CarMake::create([
            'name' => 'Honda',
            'slug' => 'honda',
        ]);

        $carMake->update([
            'name' => 'Honda Motor Co.',
            'slug' => 'honda-motor-co',
        ]);

        $this->assertEquals('Honda Motor Co.', $carMake->name);
        $this->assertEquals('honda-motor-co', $carMake->slug);
    }

    public function test_models_relationship(): void
    {
        $carMake = new CarMake();

        $relation = $carMake->models();

        $this->assertInstanceOf(HasMany::class, $relation);
        $this->assertEquals('make_id', $relation->getForeignKeyName());
        $this->assertInstanceOf(CarModel::class, $relation->getRelated());
    }

    public function test_models_relationship_functionality(): void
    {
        $carMake = CarMake::create([
            'name' => 'Ford',
            'slug' => 'ford',
        ]);

        // Create related car models
        $carMake->models()->create([
            'name' => 'F-150',
            'slug' => 'f-150',
        ]);

        $carMake->models()->create([
            'name' => 'Mustang',
            'slug' => 'mustang',
        ]);

        $this->assertCount(2, $carMake->models);
        $this->assertEquals('F-150', $carMake->models->first()->name);
        $this->assertEquals('Mustang', $carMake->models->last()->name);
    }

    public function test_id_is_cast_to_integer(): void
    {
        $carMake = CarMake::create([
            'name' => 'BMW',
            'slug' => 'bmw',
        ]);

        $this->assertIsInt($carMake->id);
    }

    public function test_can_mass_assign_fillable_attributes(): void
    {
        $attributes = [
            'name' => 'Mercedes-Benz',
            'slug' => 'mercedes-benz',
        ];

        $carMake = new CarMake($attributes);

        $this->assertEquals('Mercedes-Benz', $carMake->name);
        $this->assertEquals('mercedes-benz', $carMake->slug);
    }

    public function test_timestamps_are_automatically_managed(): void
    {
        $carMake = CarMake::create([
            'name' => 'Audi',
            'slug' => 'audi',
        ]);

        $this->assertNotNull($carMake->created_at);
        $this->assertNotNull($carMake->updated_at);
        $this->assertEquals($carMake->created_at, $carMake->updated_at);

        sleep(1);
        $carMake->touch();

        $this->assertGreaterThan($carMake->created_at, $carMake->updated_at);
    }

    public function test_can_find_car_make_by_slug(): void
    {
        CarMake::create([
            'name' => 'Volkswagen',
            'slug' => 'volkswagen',
        ]);

        $carMake = CarMake::where('slug', 'volkswagen')->first();

        $this->assertInstanceOf(CarMake::class, $carMake);
        $this->assertEquals('Volkswagen', $carMake->name);
    }

    public function test_can_delete_car_make(): void
    {
        $carMake = CarMake::create([
            'name' => 'Test Make',
            'slug' => 'test-make',
        ]);

        $id = $carMake->id;
        $carMake->delete();

        $this->assertDatabaseMissing('car_makes', ['id' => $id]);
    }
}