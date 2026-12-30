<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_weekly_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('week_start');
            $table->date('week_end');
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedInteger('presented_properties')->default(0);
            $table->unsignedInteger('presentations')->default(0);
            $table->unsignedInteger('contacted_prospects')->default(0);
            $table->unsignedInteger('new_partnerships')->default(0);
            $table->unsignedInteger('deals')->default(0);
            $table->unsignedInteger('auto_new_partnerships')->default(0);
            $table->unsignedInteger('auto_deals')->default(0);
            $table->text('comment')->nullable();
            $table->json('record_events')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'week_start']);
            $table->index(['week_start', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_weekly_reports');
    }
};
