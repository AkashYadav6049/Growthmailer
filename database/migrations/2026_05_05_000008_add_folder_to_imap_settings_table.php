<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('imap_settings', function (Blueprint $table) {
            $table->string('folder')->default('INBOX')->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('imap_settings', function (Blueprint $table) {
            $table->dropColumn('folder');
        });
    }
};
