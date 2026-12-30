<?php

namespace App\Filament\Admin\Resources\LeadActivityResource\Pages;

use App\Filament\Admin\Resources\LeadActivityResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditLeadActivity extends EditRecord
{
    protected static string $resource = LeadActivityResource::class;

    public function getTitle(): string
    {
        return 'Rediģēt līdu aktivitāti';
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->label('Dzēst'),
        ];
    }
}
