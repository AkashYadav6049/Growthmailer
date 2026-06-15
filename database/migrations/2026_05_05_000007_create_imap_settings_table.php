<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imap_settings', function (Blueprint $table) {
            $table->id();
            $table->string('host')->default('imap.hostinger.com');
            $table->unsignedInteger('port')->default(993);
            $table->string('encryption')->nullable()->default('ssl');
            $table->string('username');
            $table->text('password');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sync_limit')->default(50);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });

        DB::table('imap_settings')->insert([
            'host' => 'imap.hostinger.com',
            'port' => 993,
            'encryption' => 'ssl',
            'username' => 'Akashayadav6049@gmail.com',
            'password' => Crypt::encryptString('your_password'),
            'is_active' => true,
            'sync_limit' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('imap_settings');
    }
};
