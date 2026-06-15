<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('company')->nullable();
            $table->string('title')->nullable();
            $table->string('website')->nullable();
            $table->string('domain')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('email')->nullable()->index();
            $table->string('phone')->nullable();
            $table->string('category')->nullable()->index();
            $table->string('source')->nullable();
            $table->string('status')->default('New')->index();
            $table->string('email_verification_status')->nullable();
            $table->json('suggested_emails')->nullable();
            $table->date('last_contact_date')->nullable();
            $table->date('follow_up_date')->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
