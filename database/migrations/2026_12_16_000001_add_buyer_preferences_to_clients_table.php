<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            $table->json('buyer_property_types')->nullable()->after('notes_md');
            $table->json('buyer_locations')->nullable()->after('buyer_property_types');
            $table->decimal('buyer_budget_min', 12, 2)->nullable()->after('buyer_locations');
            $table->decimal('buyer_budget_max', 12, 2)->nullable()->after('buyer_budget_min');
            $table->decimal('buyer_area_min', 12, 2)->nullable()->after('buyer_budget_max');
            $table->decimal('buyer_area_max', 12, 2)->nullable()->after('buyer_area_min');
            $table->boolean('buyer_bank_financing')->nullable()->after('buyer_area_max');
            $table->boolean('buyer_bank_approved')->nullable()->after('buyer_bank_financing');
            $table->text('buyer_extra_wishes')->nullable()->after('buyer_bank_approved');
            $table->string('buyer_status')->nullable()->index()->after('buyer_extra_wishes');
            $table->timestamp('buyer_consent_at')->nullable()->after('buyer_status');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            $table->dropColumn([
                'buyer_property_types',
                'buyer_locations',
                'buyer_budget_min',
                'buyer_budget_max',
                'buyer_area_min',
                'buyer_area_max',
                'buyer_bank_financing',
                'buyer_bank_approved',
                'buyer_extra_wishes',
                'buyer_status',
                'buyer_consent_at',
            ]);
        });
    }
};
