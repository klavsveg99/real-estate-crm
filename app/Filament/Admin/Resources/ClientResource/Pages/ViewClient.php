<?php

namespace App\Filament\Admin\Resources\ClientResource\Pages;

use App\Filament\Admin\Resources\ClientResource;
use App\Models\BuyerPropertyOffer;
use App\Models\Client;
use App\Services\Buyers\BuyerMatcher;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Livewire\Attributes\On;

class ViewClient extends ViewRecord
{
    protected static string $resource = ClientResource::class;

    public function getTitle(): string
    {
        return 'Skatīt klientu';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getFormContentComponent(),
            View::make('filament.admin.resources.client-resource.pages.partials.buyer-matches')
                ->viewData(fn (): array => ['record' => $this->getRecord()]),
            $this->getRelationManagersContentComponent(),
        ]);
    }

    #[On('pdc-offer-sent')]
    public function offerSent(): void
    {
        // Re-render after sending a buyer offer.
    }

    public function setBuyerResponse(int $propertyId, string $response): void
    {
        $record = $this->getRecord();

        if (! $record instanceof Client) {
            return;
        }

        if (! array_key_exists($response, BuyerPropertyOffer::RESPONSES)) {
            return;
        }

        $hasMatch = app(BuyerMatcher::class)
            ->matchesForClient($record)
            ->contains(fn (array $match): bool => (int) $match['property']->id === $propertyId);

        $existing = $record->buyerOffers()->where('crm_property_id', $propertyId)->exists();

        if (! $hasMatch && ! $existing) {
            return;
        }

        $offer = BuyerPropertyOffer::query()->firstOrNew([
            'client_id' => $record->id,
            'crm_property_id' => $propertyId,
        ]);
        $offer->response_status = $response;
        $offer->responded_at = now();
        $offer->save();
    }

    protected function getHeaderActions(): array
    {
        // Send/email + WhatsApp live only in the attachment rows'
        // "Nosūtīt" popup - never in the page header.
        return [
            Actions\EditAction::make()->label('Rediģēt'),
        ];
    }
}
