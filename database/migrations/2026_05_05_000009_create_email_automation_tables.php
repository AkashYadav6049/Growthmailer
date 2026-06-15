<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automation_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->nullable();
            $table->string('status')->default('Active')->index();
            $table->unsignedInteger('max_steps')->default(3);
            $table->boolean('stop_on_reply')->default(true);
            $table->boolean('stop_on_unsubscribe')->default(true);
            $table->timestamps();
        });

        Schema::create('automation_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('automation_sequence_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('step_order');
            $table->unsignedInteger('delay_days')->default(3);
            $table->string('subject')->nullable();
            $table->longText('body');
            $table->string('template_type')->nullable();
            $table->boolean('use_ai')->default(false);
            $table->timestamps();

            $table->unique(['automation_sequence_id', 'step_order']);
        });

        Schema::create('lead_automations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('automation_sequence_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('current_step')->default(0);
            $table->string('status')->default('Active')->index();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamp('next_run_at')->nullable()->index();
            $table->string('stopped_reason')->nullable();
            $table->timestamps();
        });

        Schema::table('campaigns', function (Blueprint $table) {
            $table->foreignId('automation_sequence_id')->nullable()->after('type')->constrained('automation_sequences')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('automation_sequence_id');
        });
        Schema::dropIfExists('lead_automations');
        Schema::dropIfExists('automation_steps');
        Schema::dropIfExists('automation_sequences');
    }
};
