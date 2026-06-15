<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_finder_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('website_url');
            $table->string('domain')->nullable()->index();
            $table->string('status')->default('pending')->index();
            $table->string('best_email')->nullable();
            $table->string('best_email_type')->nullable();
            $table->unsignedTinyInteger('confidence')->nullable();
            $table->json('found_emails')->nullable();
            $table->json('categorized_emails')->nullable();
            $table->json('found_phones')->nullable();
            $table->json('categorized_phones')->nullable();
            $table->json('crawled_pages')->nullable();
            $table->json('source_pages')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_finder_results');
    }
};
