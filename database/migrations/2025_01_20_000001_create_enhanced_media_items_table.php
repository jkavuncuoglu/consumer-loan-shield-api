<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('original_name');
            $table->string('path');
            $table->string('disk')->default('public');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('alt_text')->nullable();
            $table->text('description')->nullable();
            $table->string('folder')->nullable();
            $table->boolean('is_optimized')->default(false);
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('updated_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['mime_type', 'folder']);
            $table->index(['folder', 'created_at']);
            $table->index('created_by');

            // Only add fulltext index if using MySQL
            if (config('database.default') !== 'sqlite') {
                $table->fullText(['name', 'original_name', 'alt_text', 'description']);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_items');
    }
};
