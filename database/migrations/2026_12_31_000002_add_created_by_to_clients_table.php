<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            $table->foreignId('created_by_user_id')->nullable()->after('owner_user_id')->constrained('users')->nullOnDelete();
        });

        // Legacy clients have no creator recorded. The owner is the safest
        // approximation for historical reporting and new-partnership counts.
        DB::table('clients')->whereNull('created_by_user_id')->update([
            'created_by_user_id' => DB::raw('owner_user_id'),
        ]);
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('created_by_user_id');
        });
    }
};
