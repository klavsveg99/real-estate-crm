<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_weekly_targets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('metric', 50);
            $table->unsignedInteger('target_value')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'metric']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_weekly_targets');
    }
};
