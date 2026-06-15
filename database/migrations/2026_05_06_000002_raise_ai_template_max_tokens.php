<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('ai_settings')
            ->where('max_tokens', '<', 1200)
            ->update(['max_tokens' => 1200]);
    }

    public function down(): void
    {
        //
    }
};
