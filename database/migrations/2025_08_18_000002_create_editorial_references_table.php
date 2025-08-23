<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('editorial_references', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->string('title');
            $table->string('url', 2048);
            $table->text('description')->nullable();
            $table->enum('rel', ['nofollow', 'sponsored', 'external', 'none'])->default('external');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->foreign('post_id')->references('id')->on('posts')->onDelete('cascade');
            $table->index(['post_id']);
            $table->index(['rel']);
            $table->index(['archived_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('editorial_references');
    }
};
