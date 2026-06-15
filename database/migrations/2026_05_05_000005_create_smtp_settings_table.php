<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('smtp_settings', function (Blueprint $table) {
            $table->id();
            $table->string('mailer')->default('smtp');
            $table->string('host');
            $table->unsignedInteger('port');
            $table->string('username');
            $table->text('password');
            $table->string('encryption')->nullable();
            $table->string('from_address');
            $table->string('from_name');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('daily_send_limit')->default(50);
            $table->unsignedInteger('send_delay_seconds')->default(30);
            $table->timestamps();
        });

        DB::table('smtp_settings')->insert([
            'mailer' => 'smtp',
            'host' => 'smtp.hostinger.com',
            'port' => 465,
            'username' => 'Akashayadav6049@gmail.com',
            'password' => Crypt::encryptString('encrypted password'),
            'encryption' => 'ssl',
            'from_address' => 'Akashayadav6049@gmail.com',
            'from_name' => 'Your Name',
            'is_active' => true,
            'daily_send_limit' => 50,
            'send_delay_seconds' => 30,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('smtp_settings');
    }
};
