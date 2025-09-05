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
        Schema::table('posts', function (Blueprint $table) {
            $table->string('primary_image')->nullable()->after('canonical_url');
            $table->string('og_title')->nullable()->after('primary_image');
            $table->string('og_description')->nullable()->after('og_title');
            $table->longText('og_image_url')->nullable()->after('og_description');
            $table->longText('twitter_title')->nullable()->after('og_image_url');
            $table->longText('twitter_description')->nullable()->after('twitter_title');
            $table->longText('twitter_image_url')->nullable()->after('twitter_description');
            $table->longText('schema')->nullable()->after('twitter_image_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('primary_image');
            $table->dropColumn('og_title');
            $table->dropColumn('og_description');
            $table->dropColumn('og_image_url');
            $table->dropColumn('twitter_title');
            $table->dropColumn('twitter_description');
            $table->dropColumn('twitter_image_url');
            $table->dropColumn('schema');
        });
    }
};
