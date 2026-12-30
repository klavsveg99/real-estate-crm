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
        Schema::create('agent_lead_activities', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('category')->default('clients')->index();
            $table->string('unit_label', 100);
            $table->unsignedInteger('unit_size')->default(1);
            $table->unsignedInteger('points_per_unit')->default(1);
            $table->boolean('active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        $rows = [
            ['Aukstais zvans īpašniekam', 'clients', 'zvani', 1, 1],
            ['WhatsApp ziņa īpašniekam no ss.lv', 'clients', 'ziņas', 1, 1],
            ['Zvans "vecajam nē"', 'clients', 'zvani', 1, 2],
            ['Zvans ilgi stāvoša sludinājuma īpašniekam ar ieteikumu', 'clients', 'zvani', 1, 3],
            ['Ziņa siltajam kontaktam', 'clients', 'ziņas', 1, 2],
            ['Bezmaksas cenas novērtējums', 'sales', 'novērtējumi', 1, 5],
            ['Sarunāts jauns partneris', 'clients', 'partneri', 1, 10],
            ['Atvērto durvju diena kaimiņiem', 'sales', 'pasākumi', 1, 40],
            ['Ziņa bijušajam klientam par 10% principu', 'clients', 'ziņas', 1, 5],
            ['Saņemts ieteikums (10% likums)', 'clients', 'ieteikumi', 1, 10],
            ['Sludinājums Facebook grupā', 'marketing', 'sludinājumi', 1, 3],
            ['Posts sociālajos tīklos', 'marketing', 'posti', 1, 3],
            ['Izglītojošs raksts', 'marketing', 'raksti', 1, 25],
            ['Jauni Facebook draugi', 'marketing', 'draugi', 10, 5],
            ['Jauni LinkedIn kontakti', 'marketing', 'kontakti', 10, 5],
            ['Atbilde apkaimes Facebook grupā', 'marketing', 'atbildes', 1, 1],
            ['Īsais video publicēts', 'marketing', 'video', 1, 10],
            ['WhatsApp statuss', 'marketing', 'dienas', 1, 3],
            ['Saņemta Google / Facebook atsauksme', 'marketing', 'atsauksmes', 1, 40],
            ['Sludinājums vietējā avīzē', 'marketing', 'publikācijas', 1, 30],
        ];

        $insert = [];
        foreach ($rows as $index => [$name, $category, $unitLabel, $unitSize, $points]) {
            $insert[] = [
                'name' => $name,
                'category' => $category,
                'unit_label' => $unitLabel,
                'unit_size' => $unitSize,
                'points_per_unit' => $points,
                'active' => true,
                'sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('agent_lead_activities')->insert($insert);
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_lead_activities');
    }
};
