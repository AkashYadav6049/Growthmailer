<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('price_monthly', 10, 2)->nullable();
            $table->string('currency')->default('INR');
            $table->unsignedInteger('max_leads')->nullable();
            $table->unsignedInteger('max_campaigns_per_month')->nullable();
            $table->unsignedInteger('max_emails_per_day')->nullable();
            $table->unsignedInteger('max_ai_requests_per_month')->nullable();
            $table->unsignedInteger('max_users')->nullable();
            $table->unsignedInteger('storage_limit_mb')->nullable();
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('business_type')->nullable();
            $table->string('owner_name')->nullable();
            $table->string('owner_email')->nullable();
            $table->string('phone')->nullable();
            $table->string('website')->nullable();
            $table->string('logo')->nullable();
            $table->string('status')->default('active')->index();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('trial_ends_at')->nullable();
            $table->string('subscription_status')->default('trial')->index();
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        Schema::create('tenant_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role')->default('admin');
            $table->json('permissions')->nullable();
            $table->string('status')->default('active')->index();
            $table->timestamps();

            $table->unique(['tenant_id', 'user_id']);
        });

        $now = now();
        DB::table('plans')->insert([
            [
                'name' => 'Free Trial',
                'slug' => 'free-trial',
                'price_monthly' => 0,
                'currency' => 'INR',
                'max_leads' => 100,
                'max_campaigns_per_month' => 2,
                'max_emails_per_day' => 20,
                'max_ai_requests_per_month' => 20,
                'max_users' => 1,
                'storage_limit_mb' => 100,
                'features' => json_encode(['Free templates', 'MX email finder', 'Basic campaigns']),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'price_monthly' => 999,
                'currency' => 'INR',
                'max_leads' => 1000,
                'max_campaigns_per_month' => 10,
                'max_emails_per_day' => 50,
                'max_ai_requests_per_month' => 100,
                'max_users' => 2,
                'storage_limit_mb' => 500,
                'features' => json_encode(['AI templates', 'Campaign automations', 'Inbox replies']),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Growth',
                'slug' => 'growth',
                'price_monthly' => 2999,
                'currency' => 'INR',
                'max_leads' => 5000,
                'max_campaigns_per_month' => 50,
                'max_emails_per_day' => 200,
                'max_ai_requests_per_month' => 500,
                'max_users' => 5,
                'storage_limit_mb' => 2000,
                'features' => json_encode(['Advanced reporting', 'Higher limits', 'Marketing assets']),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Agency',
                'slug' => 'agency',
                'price_monthly' => 7999,
                'currency' => 'INR',
                'max_leads' => 100000,
                'max_campaigns_per_month' => 500,
                'max_emails_per_day' => 1000,
                'max_ai_requests_per_month' => 2000,
                'max_users' => 20,
                'storage_limit_mb' => 10000,
                'features' => json_encode(['Agency scale', 'Team access', 'Priority limits']),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'price_monthly' => null,
                'currency' => 'INR',
                'max_leads' => null,
                'max_campaigns_per_month' => null,
                'max_emails_per_day' => null,
                'max_ai_requests_per_month' => null,
                'max_users' => null,
                'storage_limit_mb' => null,
                'features' => json_encode(['Custom limits', 'Managed onboarding', 'Enterprise support']),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_users');
        Schema::dropIfExists('tenants');
        Schema::dropIfExists('plans');
    }
};
