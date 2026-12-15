<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\CrmPropertyResource\Pages;

use App\Filament\Admin\Actions\LawyerDocumentAction;
use App\Filament\Admin\Resources\CrmPropertyResource;
use App\Filament\Forms\Components\AttachmentsGrid;
use App\Models\BuyerPropertyOffer;
use App\Models\Client;
use App\Services\Buyers\BuyerMatcher;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Livewire\Attributes\On;

class ViewCrmProperty extends ViewRecord
{
    protected static string $resource = CrmPropertyResource::class;

    protected string $view = 'filament.admin.resources.crm-property-resource.pages.view-crm-property';

    /**
     * Pēc e-pasta nosūtīšanas klientam pārzīmējam lapu, lai pogas vietā
     * uzreiz parādītos "Nosūtīts" (stāvoklis nāk no darbību žurnāla).
     */
    #[On('pdc-client-email-sent')]
    public function clientEmailSent(): void
    {
        // Atkārtots renderējums.
    }

    #[On('pdc-offer-sent')]
    public function offerSent(): void
    {
        // Atkārtots renderējums - parāda piedāvājuma datumu.
    }

    public function setBuyerResponse(int $clientId, string $response): void
    {
        $property = $this->getRecord();

        if (! $property instanceof \App\Models\CrmProperty) {
            return;
        }

        if (! array_key_exists($response, BuyerPropertyOffer::RESPONSES)) {
            return;
        }

        $hasMatch = app(BuyerMatcher::class)
            ->matchesForProperty($property)
            ->contains(fn (array $match): bool => (int) $match['client']->id === $clientId);

        $existing = $property->buyerOffers()->where('client_id', $clientId)->exists();

        if (! $hasMatch && ! $existing) {
            return;
        }

        $offer = BuyerPropertyOffer::query()->firstOrNew([
            'client_id' => $clientId,
            'crm_property_id' => $property->id,
        ]);
        $offer->response_status = $response;
        $offer->responded_at = now();
        $offer->save();
    }

    public function getTitle(): string
    {
        return 'Skatīt īpašumu';
    }

    /**
     * The custom view blade renders the readable sections itself; the form
     * only carries the documents grid so the view page gets the same
     * attachment rows (send/remove) as the edit page and clients.
     */
    public function form(Schema $schema): Schema
    {
        // Fotogrāfs dokumentus tikai apskata - bez dzēšanas vai nosūtīšanas.
        if (auth()->user()?->isPhoto()) {
            return $schema->components([
                AttachmentsGrid::make('attachments_documents')
                    ->label('Dokumenti')
                    ->hiddenLabel()
                    ->reorderable(false)
                    ->multiselect(false)
                    ->deletable(false)
                    ->collection('documents')
                    ->columnSpanFull(),
            ]);
        }

        return $schema->components([
            AttachmentsGrid::make('attachments_documents')
                ->label('Dokumenti')
                ->hiddenLabel()
                ->reorderable(false)
                ->multiselect(false)
                ->deletable()
                ->collection('documents')
                ->propertySendable()
                ->columnSpanFull(),
        ]);
    }

    protected function getHeaderActions(): array
    {
        $actions = [];

        $actions[] = Actions\ActionGroup::make([
            Actions\Action::make('pdf_short')
                ->label('Īsais PDF (1 lpp.)')
                ->icon('heroicon-o-document')
                ->color('gray')
                ->url(fn (): string => route('properties.marketing', [
                    'propertySlug' => $this->record->slug ?? $this->record->getKey(),
                ]))
                ->openUrlInNewTab(),
            Actions\Action::make('pdf_long')
                ->label('Garais PDF (4 lpp.)')
                ->icon('heroicon-o-document-text')
                ->color('gray')
                ->url(fn (): string => route('properties.marketing.long', [
                    'propertySlug' => $this->record->slug ?? $this->record->getKey(),
                ]))
                ->openUrlInNewTab(),
        ])
            ->label('Ģenerēt PDF')
            ->icon('heroicon-o-document-arrow-down')
            ->color('gray')
            ->button();

        $actions[] = LawyerDocumentAction::make();

        $actions[] = Actions\EditAction::make()->label('Rediģēt');

        $actions[] = Actions\Action::make('open_site')
            ->label('Atvērt mājaslapā')
            ->icon('heroicon-o-arrow-top-right-on-square')
            ->visible(fn (): bool => (bool) $this->record?->isPubliclyListed())
            ->url(fn () => $this->record->public_url)
            ->openUrlInNewTab();

        $actions[] = Actions\Action::make('restore_property')
            ->label('Atjaunot')
            ->icon('heroicon-o-arrow-path')
            ->color('gray')
            ->visible(fn (): bool => $this->record?->status === 'deleted'
                && ! auth()->user()?->isPhoto())
            ->requiresConfirmation()
            ->modalHeading('Atjaunot īpašumu?')
            ->modalDescription('Īpašums atgriezīsies kā melnraksts un būs redzams aktīvo īpašumu sarakstā.')
            ->modalSubmitActionLabel('Atjaunot')
            ->action(function (): void {
                $this->record->update(['status' => 'draft']);
                Notification::make()
                    ->title('Īpašums atjaunots')
                    ->success()
                    ->send();
            });

        return $actions;
    }
}
