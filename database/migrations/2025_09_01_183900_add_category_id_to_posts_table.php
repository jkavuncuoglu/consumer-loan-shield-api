<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('posts', 'category_id')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->foreignId('category_id')
                    ->nullable()
                    ->after('status')
                    ->constrained('categories')
                    ->nullOnDelete();
                $table->index('category_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('posts', 'category_id')) {
            Schema::table('posts', function (Blueprint $table) {
                // Drop the foreign key and the column
                try {
                    $table->dropConstrainedForeignId('category_id');
                } catch (Throwable $e) {
                    // Fallback for drivers that don't support dropConstrainedForeignId
                    try {
                        $table->dropForeign(['category_id']);
                    } catch (Throwable $e2) {
                        // ignore
                    }
                    try {
                        $table->dropColumn('category_id');
                    } catch (Throwable $e3) {
                        // ignore
                    }
                    return;
                }
            });
        }
    }
};
