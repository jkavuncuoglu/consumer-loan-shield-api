<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('car_makes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('country', 80)->nullable();
            $table->timestamps();
        });

        Schema::create('car_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('make_id')->constrained('car_makes')->cascadeOnDelete();
            // EPA naming fields
            $table->string('division', 120)->nullable();         // Division
            $table->string('carline', 160);                      // Carline (model name as in EPA)
            $table->string('slug', 180);                         // normalized slug for routing
            $table->string('car_truck_category', 120)->nullable(); // Car/Truck Category - Cash for Clunkers Bill.
            $table->string('carline_class', 120)->nullable();    // Carline Class
            $table->string('carline_class_desc', 200)->nullable();
            $table->unique(['make_id', 'carline']);
            $table->timestamps();
        });

        Schema::create('car_model_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('model_id')->constrained('car_models')->cascadeOnDelete();
            $table->smallInteger('year'); // Model Year
            // Label/descriptive fields that vary by year
            $table->string('descriptor', 80)->nullable();        // Descriptor - Model Type (<= 40 in EPA, allow 80)
            $table->date('release_date')->nullable();            // Release Date
            $table->string('epa_fe_label_dataset_id', 64)->nullable();
            $table->boolean('unique_label')->nullable();
            $table->boolean('label_recalc')->nullable();
            $table->boolean('relabel')->nullable();
            $table->string('relabel_desc', 255)->nullable();
            $table->boolean('suppressed')->nullable();
            $table->boolean('police_emerg')->nullable();
            // Ratings at year-level (if not per-trim)
            $table->tinyInteger('fe_rating')->nullable();        // FE Rating (1-10)
            $table->tinyInteger('ghg_rating')->nullable();       // GHG Rating (1-10)
            $table->unique(['model_id', 'year']);
            $table->timestamps();
        });

        Schema::create('car_trims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('model_year_id')->constrained('car_model_years')->cascadeOnDelete();
            $table->string('name', 160)->nullable(); // Trim name if present

            // Identifiers from EPA
            $table->string('verify_mfr_cd', 40)->nullable();         // Verify Mfr Cd
            $table->unsignedInteger('model_type_index')->nullable(); // Index (Model Type Index)

            // Powertrain
            $table->decimal('engine_displ', 4, 1)->nullable();       // Eng Displ (L)
            $table->unsignedTinyInteger('cylinders')->nullable();    // # Cyl
            $table->string('air_aspir_method', 60)->nullable();
            $table->string('air_aspiration_method_desc', 160)->nullable();

            // Transmission
            $table->string('trans', 40)->nullable();                 // Trans
            $table->string('trans_desc', 160)->nullable();           // Trans Desc
            $table->string('trans_other', 160)->nullable();
            $table->unsignedTinyInteger('gears')->nullable();        // # Gears
            $table->boolean('lockup_torque_converter')->nullable();
            $table->boolean('trans_creeper_gear')->nullable();

            // Drivetrain
            $table->string('drive_sys', 60)->nullable();
            $table->string('drive_desc', 160)->nullable();

            // Fuels
            $table->unsignedTinyInteger('max_ethanol_percent')->nullable();   // Max Ethanol % - Gasoline
            $table->unsignedTinyInteger('max_biodiesel_percent')->nullable(); // Max Biodiesel %
            $table->boolean('guzzler')->nullable();                           // Guzzler?
            $table->boolean('guzzler_exempt')->nullable();
            $table->string('guzzler_exempt_desc', 160)->nullable();

            // Conventional fuel FE (guide MPGs)
            $table->decimal('city_fe_guide', 4, 1)->nullable();
            $table->decimal('hwy_fe_guide', 4, 1)->nullable();
            $table->decimal('comb_fe_guide', 4, 1)->nullable();

            // Conventional fuel unadjusted
            $table->decimal('city_unadj_fe', 5, 2)->nullable();
            $table->decimal('hwy_unadj_fe', 5, 2)->nullable();
            $table->decimal('comb_unadj_fe', 5, 2)->nullable();

            // Conventional fuel unrounded adjusted
            $table->decimal('city_unrd_adj_fe', 5, 2)->nullable();
            $table->decimal('hwy_unrd_adj_fe', 5, 2)->nullable();
            $table->decimal('comb_unrd_adj_fe', 5, 2)->nullable();

            // Conventional fuel range and usage
            $table->unsignedSmallInteger('range1')->nullable();  // Range1 - Driving Range
            $table->decimal('fuel_usage1', 7, 3)->nullable();
            $table->string('fuel_usage_desc1', 120)->nullable();
            $table->string('fuel_unit1', 40)->nullable();
            $table->string('fuel_unit_desc1', 120)->nullable();
            $table->unsignedInteger('annual_fuel_cost1')->nullable(); // Annual Fuel1 Cost (Guide/EPA)

            // Alternative fuel FE (guide MPGe/MPG)
            $table->decimal('city2_fe_guide', 5, 1)->nullable();
            $table->decimal('hwy2_fe_guide', 5, 1)->nullable();
            $table->decimal('comb2_fe_guide', 5, 1)->nullable();

            // Alternative fuel unadjusted
            $table->decimal('city2_unadj_fe', 5, 2)->nullable();
            $table->decimal('hwy2_unadj_fe', 5, 2)->nullable();
            $table->decimal('comb2_unadj_fe', 5, 2)->nullable();

            // Alternative fuel unrounded adjusted
            $table->decimal('city2_unrd_adj_fe', 5, 2)->nullable();
            $table->decimal('hwy2_unrd_adj_fe', 5, 2)->nullable();
            $table->decimal('comb2_unrd_adj_fe', 5, 2)->nullable();

            // Alternative fuel range and usage
            $table->unsignedSmallInteger('range2')->nullable();
            $table->decimal('fuel2_usage', 7, 3)->nullable();
            $table->string('fuel2_usage_desc', 120)->nullable();
            $table->string('fuel2_unit', 40)->nullable();
            $table->string('fuel2_unit_desc', 120)->nullable();
            $table->unsignedInteger('fuel2_annual_fuel_cost')->nullable();

            // CO2, label costs, and ratings
            $table->unsignedSmallInteger('city_co2')->nullable();     // City CO2 Rounded Adjusted (primary fuel)
            $table->unsignedSmallInteger('hwy_co2')->nullable();
            $table->unsignedSmallInteger('comb_co2')->nullable();
            $table->unsignedSmallInteger('city2_co2')->nullable();    // Alt fuel
            $table->unsignedSmallInteger('hwy2_co2')->nullable();
            $table->unsignedSmallInteger('comb2_co2')->nullable();

            $table->unsignedInteger('epa_calculated_annual_fuel_cost')->nullable();
            $table->unsignedTinyInteger('epa_calculated_gas_guzzler_mpg')->nullable();
            $table->unsignedTinyInteger('mfr_calculated_gas_guzzler_mpg')->nullable();
            $table->boolean('epa_calculated_gas_guzzler_indicator')->nullable();

            // Charging / PHEV (optional)
            $table->decimal('charge_time_240v_hours', 5, 2)->nullable();
            $table->decimal('charge_time_120v_hours', 5, 2)->nullable();
            $table->unsignedSmallInteger('phev_total_range')->nullable();
            $table->unsignedSmallInteger('city_phev_mpge')->nullable();
            $table->unsignedSmallInteger('hwy_phev_mpge')->nullable();
            $table->unsignedSmallInteger('comb_phev_mpge')->nullable();

            // Misc searchable fields
            $table->string('calc_approach_desc', 160)->nullable();
            $table->string('model_type_desc_mfr', 160)->nullable();

            // Catch‑all for additional EPA columns you may import later
            $table->json('extras')->nullable();

            // Indexes to speed up form lookups
            $table->index(['engine_displ', 'cylinders']);
            $table->index(['drive_sys']);
            $table->index(['trans', 'gears']);
            $table->index(['city_fe_guide', 'hwy_fe_guide', 'comb_fe_guide']);

            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('car_trims');
        Schema::dropIfExists('car_model_years');
        Schema::dropIfExists('car_models');
        Schema::dropIfExists('car_makes');
    }
};
