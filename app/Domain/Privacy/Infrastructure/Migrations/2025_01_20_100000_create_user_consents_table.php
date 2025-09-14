<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('consent_type')->default('general'); // general, marketing, analytics, functional
            $table->boolean('consent_given')->default(false);
            $table->json('consent_data')->nullable(); // Store additional consent details
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->string('privacy_policy_version')->default('1.0');
            $table->string('cookie_policy_version')->default('1.0');
            $table->timestamps();

            $table->index(['user_id', 'consent_type']);
            $table->index(['consent_given', 'consent_type']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_consents');
    }
};
