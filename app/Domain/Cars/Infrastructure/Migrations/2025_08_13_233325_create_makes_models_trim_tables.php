<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Makes (e.g., "Acura")
        Schema::create('car_makes', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Store as-provided (case preserved)
            $table->string('slug')->nullable(); // optional normalized value for lookups
            $table->timestamps();

            $table->unique(['name']);
            $table->index(['slug']);
        });

        // 2) Models (e.g., "TL") scoped to a Make
        Schema::create('car_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('make_id')->constrained('car_makes')->cascadeOnDelete();
            $table->string('name'); // e.g., "TL"
            $table->string('slug')->nullable();
            $table->timestamps();

            $table->unique(['make_id', 'name']); // prevent dupes per make
            $table->index(['slug']);
        });

        // 3) Model Years (e.g., 2011) scoped to a Model
        Schema::create('car_model_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('model_id')->constrained('car_models')->cascadeOnDelete();
            $table->unsignedSmallInteger('year'); // e.g., 2011
            $table->timestamps();

            $table->unique(['model_id', 'year']);
            $table->index(['year']);
        });

        // 4) Trims scoped to a Model Year (e.g., "4dr Sdn 2WD", "Technology")
        Schema::create('car_trims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('model_year_id')->constrained('car_model_years')->cascadeOnDelete();
            $table->string('name'); // trim/descriptor text
            $table->timestamps();

            $table->unique(['model_year_id', 'name']);
        });

        // 5) Listings/Entries linked to a Trim (MSRP/Used/Summary rows)
        Schema::create('car_value_snapshot', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trim_id')->constrained('car_trims')->cascadeOnDelete();

            // Price + mileage
            $table->unsignedInteger('price')->nullable();    // dollars (e.g., 35305 or 8750)
            $table->unsignedInteger('mileage')->nullable();  // miles (sample shows 104471)

            // Optional pricing band for used rows (normalized to dollars)
            $table->unsignedInteger('price_lowest')->nullable();   // e.g., $8.3K => 8300
            $table->unsignedInteger('price_lower')->nullable();    // e.g., $8.9K => 8900
            $table->unsignedInteger('price_average')->nullable();  // e.g., $9.5K => 9500
            $table->unsignedInteger('price_high')->nullable();     // e.g., $10.1K => 10100

            // Type flags: msrp | used | summary
            $table->string('listing_type', 16)->index();

            // MSRP linkage for comparisons
            $table->unsignedInteger('msrp_price')->nullable();  // dollars
            $table->integer('delta_vs_msrp')->nullable();       // can be negative

            $table->timestamps();

            // Helpful index for common queries
            $table->index(['trim_id', 'listing_type'], 'idx_entries_trim_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_value_snapshot');
        Schema::dropIfExists('car_trims');
        Schema::dropIfExists('car_model_years');
        Schema::dropIfExists('car_models');
        Schema::dropIfExists('car_makes');
    }
};
