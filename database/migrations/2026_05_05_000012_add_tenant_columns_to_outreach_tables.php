<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'leads',
        'campaigns',
        'campaign_leads',
        'email_templates',
        'smtp_settings',
        'ai_settings',
        'imap_settings',
        'automation_sequences',
        'automation_steps',
        'lead_automations',
        'incoming_emails',
        'reply_drafts',
    ];

    public function up(): void
    {
        $defaultPlan = DB::table('plans')->where('slug', 'free-trial')->value('id');
        $tenantId = DB::table('tenants')->insertGetId([
            'name' => config('app.name', 'Default Tenant'),
            'slug' => 'default',
            'business_type' => 'other',
            'status' => 'active',
            'plan_id' => $defaultPlan,
            'trial_ends_at' => now()->addDays(14),
            'subscription_status' => 'trial',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'tenant_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('tenant_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            });

            DB::table($tableName)->update(['tenant_id' => $tenantId]);
        }

        Schema::table('leads', function (Blueprint $table) {
            if (! Schema::hasColumn('leads', 'tags')) {
                $table->json('tags')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('leads', 'custom_fields')) {
                $table->json('custom_fields')->nullable()->after('tags');
            }
        });

        Schema::table('smtp_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('smtp_settings', 'sent_today')) {
                $table->unsignedInteger('sent_today')->default(0)->after('send_delay_seconds');
            }
            if (! Schema::hasColumn('smtp_settings', 'last_sent_date')) {
                $table->date('last_sent_date')->nullable()->after('sent_today');
            }
        });

        Schema::table('campaigns', function (Blueprint $table) {
            if (! Schema::hasColumn('campaigns', 'scheduled_at')) {
                $table->timestamp('scheduled_at')->nullable()->after('failed_count');
            }
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            if (Schema::hasColumn('campaigns', 'scheduled_at')) {
                $table->dropColumn('scheduled_at');
            }
        });

        Schema::table('smtp_settings', function (Blueprint $table) {
            if (Schema::hasColumn('smtp_settings', 'sent_today')) {
                $table->dropColumn(['sent_today', 'last_sent_date']);
            }
        });

        Schema::table('leads', function (Blueprint $table) {
            if (Schema::hasColumn('leads', 'tags')) {
                $table->dropColumn(['tags', 'custom_fields']);
            }
        });

        foreach (array_reverse($this->tables) as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'tenant_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('tenant_id');
            });
        }
    }
};
