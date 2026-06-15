<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider');
            $table->text('api_key')->nullable();
            $table->string('model')->nullable();
            $table->text('base_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('daily_request_limit')->default(50);
            $table->unsignedInteger('used_today')->default(0);
            $table->date('last_used_date')->nullable();
            $table->decimal('temperature', 3, 2)->default(0.70);
            $table->unsignedInteger('max_tokens')->default(1200);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_settings');
    }
};
