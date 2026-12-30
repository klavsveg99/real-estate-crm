<?php

namespace App\Filament\Admin\Resources\LeadActivityResource\Pages;

use App\Filament\Admin\Resources\LeadActivityResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLeadActivity extends CreateRecord
{
    protected static string $resource = LeadActivityResource::class;

    public function getTitle(): string
    {
        return 'Jauna līdu aktivitāte';
    }
}
