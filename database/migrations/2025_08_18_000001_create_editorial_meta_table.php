<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('editorial_meta', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->enum('status', ['draft', 'in_review', 'approved', 'scheduled', 'published'])->default('draft');
            $table->date('due_date')->nullable();
            $table->longText('notes')->nullable();
            $table->json('checklist_json')->nullable();
            $table->timestamps();

            $table->unique('post_id');
            $table->foreign('post_id')->references('id')->on('posts')->onDelete('cascade');
            $table->foreign('owner_id')->references('id')->on('users')->nullOnDelete();
            $table->index(['status']);
            $table->index(['owner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('editorial_meta');
    }
};
