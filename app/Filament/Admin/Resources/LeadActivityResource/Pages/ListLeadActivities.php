<?php

namespace App\Filament\Admin\Resources\LeadActivityResource\Pages;

use App\Filament\Admin\Resources\LeadActivityResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListLeadActivities extends ListRecords
{
    protected static string $resource = LeadActivityResource::class;

    public function getTitle(): string
    {
        return 'Līdu aktivitātes';
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Pievienot aktivitāti'),
        ];
    }
}
