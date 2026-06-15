<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_builders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('template_name');
            $table->string('slug')->unique();
            $table->string('template_type')->index();
            $table->string('category')->nullable()->index();
            $table->string('channel')->index();
            $table->string('logo')->nullable();
            $table->string('banner_image')->nullable();
            $table->string('heading')->nullable();
            $table->string('sub_heading')->nullable();
            $table->longText('body_content')->nullable();
            $table->string('cta_button_text')->nullable();
            $table->string('cta_button_link')->nullable();
            $table->json('variables')->nullable();
            $table->longText('footer_content')->nullable();
            $table->json('social_links')->nullable();
            $table->longText('html_content')->nullable();
            $table->longText('css_content')->nullable();
            $table->json('design_json')->nullable();
            $table->string('status')->default('draft')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('template_builder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_builder_id')->constrained()->cascadeOnDelete();
            $table->string('action');
            $table->json('old_data')->nullable();
            $table->json('new_data')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_builder_logs');
        Schema::dropIfExists('template_builders');
    }
};
