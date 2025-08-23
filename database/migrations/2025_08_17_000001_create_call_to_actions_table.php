<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('call_to_actions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->enum('type', ['button', 'banner', 'inline', 'sidebar'])->default('button');
            $table->string('cta_text')->nullable();
            $table->string('cta_url')->nullable();
            $table->string('image')->nullable();
            $table->enum('position', ['top', 'middle', 'bottom', 'sidebar', 'custom'])->default('middle');
            $table->boolean('post_auto_inject')->default(true);
            $table->json('categories')->nullable();
            $table->json('tags')->nullable();
            $table->integer('priority')->default(0);
            $table->boolean('active')->default(true);
            $table->unsignedBigInteger('click_count')->default(0);
            $table->unsignedBigInteger('impression_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['active', 'position', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_to_actions');
    }
};
