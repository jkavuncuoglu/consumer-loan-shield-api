<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('post_links', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('source_post_id');
            $table->unsignedBigInteger('target_post_id');
            $table->string('anchor_text', 512)->nullable();
            $table->timestamps();

            $table->foreign('source_post_id')->references('id')->on('posts')->onDelete('cascade');
            $table->foreign('target_post_id')->references('id')->on('posts')->onDelete('cascade');
            $table->unique(['source_post_id', 'target_post_id', 'anchor_text']);
            $table->index(['source_post_id']);
            $table->index(['target_post_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_links');
    }
};
