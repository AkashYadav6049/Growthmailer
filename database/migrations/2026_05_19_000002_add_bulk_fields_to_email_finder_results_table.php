<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_finder_results', function (Blueprint $table) {
            if (! Schema::hasColumn('email_finder_results', 'batch_id')) {
                $table->string('batch_id')->nullable()->after('user_id')->index();
            }

            if (! Schema::hasColumn('email_finder_results', 'company')) {
                $table->string('company')->nullable()->after('batch_id');
            }

            if (! Schema::hasColumn('email_finder_results', 'started_at')) {
                $table->timestamp('started_at')->nullable()->after('error_message');
            }

            if (! Schema::hasColumn('email_finder_results', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('started_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('email_finder_results', function (Blueprint $table) {
            if (Schema::hasColumn('email_finder_results', 'batch_id')) {
                $table->dropIndex(['batch_id']);
                $table->dropColumn(['batch_id', 'company', 'started_at', 'completed_at']);
            }
        });
    }
};
