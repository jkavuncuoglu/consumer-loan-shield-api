<?php

use App\Domains\Vehicles\Enums\TitleBrands;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('vin', 17)->unique()->nullable();
            $table->string('make', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->year('year')->nullable();
            $table->string('trim', 100)->nullable();
            $table->string('body_type')->nullable();
            $table->string('drivetrain')->nullable();
            $table->jsonb('engine')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->string('city_mpg')->nullable();
            $table->string('hwy_mpg')->nullable();
            $table->string('comb_mpg')->nullable();
            $table->string('annual_fuel_cost')->nullable();
            $table->string('ghg_score')->nullable();
            $table->string('source')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_safety_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->jsonb('nhtsa_rating')->nullable();
            $table->string('crash_test_score')->nullable();
            $table->string('source')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_title_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->string('title_number')->nullable();
            $table->enum('title_brand', array_map(fn (TitleBrands $b) => $b->value, TitleBrands::cases()))->nullable();
            $table->string('source')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_recall_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->string('nhtsa_id')->nullable();
            $table->string('summary')->nullable();
            $table->string('remedy')->nullable();
            $table->boolean('open')->nullable();
            $table->date('recall_date')->nullable();
            $table->jsonb('raw')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
