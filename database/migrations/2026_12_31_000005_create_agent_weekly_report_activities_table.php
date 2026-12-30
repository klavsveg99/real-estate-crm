<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_weekly_report_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_id')->constrained('agent_weekly_reports')->cascadeOnDelete();
            $table->foreignId('activity_id')->nullable()->constrained('agent_lead_activities')->nullOnDelete();
            $table->string('name');
            $table->string('category')->default('clients');
            $table->string('unit_label', 100);
            $table->unsignedInteger('unit_size')->default(1);
            $table->unsignedInteger('points_per_unit')->default(1);
            $table->unsignedInteger('quantity')->default(0);
            $table->integer('points')->default(0);
            $table->string('status')->default('accepted');
            $table->timestamp('rejected_at')->nullable();
            $table->foreignId('rejected_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('admin_edited')->default(false);
            $table->timestamps();

            $table->index(['report_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_weekly_report_activities');
    }
};
