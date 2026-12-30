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
        Schema::table('crm_properties', function (Blueprint $table): void {
            $table->decimal('agent_commission_percent', 5, 2)->nullable()->after('commission_eur');
            $table->date('commission_received_at')->nullable()->after('sold_at');
        });

        // Existing sold properties must have a commission received date.
        // Use the sale date, falling back to the last update for legacy rows
        // written before sold_at was tracked.
        DB::statement("
            UPDATE crm_properties
            SET commission_received_at = COALESCE(DATE(sold_at), DATE(updated_at), DATE(created_at))
            WHERE status = 'sold' AND commission_received_at IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('crm_properties', function (Blueprint $table): void {
            $table->dropColumn(['agent_commission_percent', 'commission_received_at']);
        });
    }
};
