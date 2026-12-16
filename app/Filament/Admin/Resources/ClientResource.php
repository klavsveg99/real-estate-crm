<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ClientResource\Pages;
use App\Filament\Admin\Resources\ClientResource\RelationManagers;
use App\Filament\Forms\Components\AttachmentsGrid;
use App\Filament\Forms\Components\PersonasKodsInput;
use App\Filament\Forms\Components\PhoneInput;
use App\Models\Client;
use App\Models\CrmProperty;
use App\Rules\Phone;
use App\Support\AgentField;
use App\Support\PhoneFormat;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Support\Facades\URL;
use UnitEnum;

class ClientResource extends Resource
{
    public static function canAccess(): bool
    {
        return ! (auth()->user()?->isPhoto() ?? false)
            && ! (auth()->user()?->isStudent() ?? false);
    }

    protected static ?string $model = Client::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'Klienti';

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?string $modelLabel = 'Klients';

    protected static ?string $pluralModelLabel = 'Klienti';

    protected static ?string $recordRouteKeyName = 'slug';

    protected static ?int $navigationSort = 10;

    // Aģenti redz savus klientus un visu kopīgo pircēju bāzi (klienti ar
    // aizpildītu pircēja statusu/preferencēm) - arī atverot tiešu URL.
    public static function getEloquentQuery(): EloquentBuilder
    {
        return parent::getEloquentQuery()->when(
            ! auth()->user()?->can('manage'),
            fn ($query) => $query->where(function (EloquentBuilder $query): void {
                $query->where('owner_user_id', auth()->id())
                    ->orWhereNotNull('buyer_status');
            }),
        );
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make()->columnSpanFull()->columns(['lg' => 2])->schema([
                Grid::make(['default' => 1, 'md' => 2])->columnSpan(1)->schema([
                    Forms\Components\Select::make('person_type')
                        ->label('Personas veids')
                        ->options(Client::PERSON_TYPES)
                        ->default('fiziska')
                        ->required()
                        ->live(),
                    Forms\Components\TextInput::make('name')
                        ->label(fn (Get $get): string => $get('person_type') === 'juridiska' ? 'Uzņēmuma nosaukums' : 'Vārds, uzvārds')
                        ->required()->maxLength(255),
                    PhoneInput::make('phone')->label('Tālrunis')->maxLength(20)->rule(new Phone),
                    Forms\Components\TextInput::make('email')->label('E-pasts')->email()->maxLength(255),
                    Forms\Components\TextInput::make('address')
                        ->label(fn (Get $get): string => $get('person_type') === 'juridiska' ? 'Juridiskā adrese' : 'Adrese')
                        ->maxLength(255),
                    PersonasKodsInput::make('personas_kods')
                        ->label(fn (Get $get): string => $get('person_type') === 'juridiska' ? 'Reģistrācijas numurs' : 'Personas kods')
                        ->plain(fn (Get $get): bool => $get('person_type') === 'juridiska')
                        ->maxLength(20)
                        // Formāts XXXXXX-XXXXX (11 cipari ar domuzīmi) tikai
                        // fiziskām personām; juridiskām - brīvs reģistrācijas
                        // numurs. Lauks var palikt tukšs.
                        ->rules(fn (Get $get): array => $get('person_type') === 'juridiska' ? [] : ['regex:/^\d{6}-\d{5}$/'])
                        ->disabled(fn (string $operation) => $operation === 'view')
                        // Dzimšanas datumu aizpilda uzreiz, tiklīdz kods ir
                        // derīgs - bet tikai fiziskai personai un ja datums
                        // vēl nav norādīts.
                        ->afterStateUpdated(function ($state, Set $set, Get $get): void {
                            if ($get('person_type') === 'juridiska' || filled($get('birth_date'))) {
                                return;
                            }

                            $date = Client::birthDateFromPersonasKods($state);

                            if ($date) {
                                $set('birth_date', $date->toDateString());
                            }
                        }),
                    Forms\Components\DatePicker::make('birth_date')
                        ->label('Dzimšanas datums')
                        ->native(false)
                        ->displayFormat('d.m.Y')
                        ->visible(fn (Get $get): bool => $get('person_type') !== 'juridiska'),
                    Forms\Components\TextInput::make('bank_account')
                        ->label('Bankas konta numurs')
                        ->maxLength(64),
                    Forms\Components\Select::make('source')
                        ->label('Avots (kā uzzināja)')
                        ->searchable()
                        ->live()
                        // Fiziskai personai rindā pirms avota ir dzimšanas
                        // datums, tāpēc avots paliek viens; aizņemam visu
                        // rindu, lai nepaliktu tukša otrā kolonna. Juridiskai
                        // personai tas pārojas ar bankas kontu.
                        ->columnSpan(fn (Get $get): int|string => $get('person_type') === 'juridiska' ? 1 : 'full')
                        // Iekļauj arī ierakstā jau saglabāto vērtību, ja tā
                        // vairs nav sarakstā - citādi vecs "Avots" bloķē
                        // saglabāšanu ar neredzamu kļūdu.
                        ->options(fn (?Client $record = null): array => Client::sourceOptions($record?->source))
                        ->placeholder('Izvēlieties avotu'),
                    Forms\Components\TextInput::make('source_other')
                        ->label('Avots - precizējums')
                        ->maxLength(200)
                        ->visible(fn (callable $get): bool => $get('source') === 'Cits')
                        ->columnSpanFull(),

                    // Statuss un atbildīgais aģents vienā rindā. Aģenta lauks
                    // nav redzams aģentiem (tikai adminiem un skata režīmā) -
                    // tad statuss aizņem visu rindu, lai nepaliek tukša kolonna.
                    Grid::make(['default' => 1, 'md' => 2])->columnSpanFull()->schema([
                        Forms\Components\Select::make('status')
                            ->label('Statuss')
                            ->options(Client::STATUSES)
                            ->default('active')
                            ->required()
                            ->live()
                            ->columnSpan(['default' => AgentField::siblingSpan()]),
                        Forms\Components\Select::make('owner_user_id')
                            ->label('Atbildīgais aģents')
                            ->relationship('owner', 'name', modifyQueryUsing: fn (EloquentBuilder $query) => $query->assignable())
                            ->searchable()
                            ->preload()
                            ->optionsLimit(20)
                            ->required()
                            ->visible(AgentField::visible())
                            ->disabled(AgentField::disabled()),
                    ]),
                    // Līda turpmākā saziņa: abi lauki parādās tikai līdam
                    // (statuss maina redzamību uzreiz), katrs savā rindā.
                    // Datums līdam ir obligāts - bez tā līds neparādītos
                    // atgādinājumos. Slēptam laukam Filament noteikumu
                    // nepārbauda, tāpēc prasība attiecas tikai uz līdu.
                    Forms\Components\DatePicker::make('follow_up_at')
                        ->label('Nākamās saziņas datums')
                        ->native(false)
                        ->displayFormat('d.m.Y')
                        ->columnSpanFull()
                        ->visible(fn (Get $get): bool => $get('status') === 'lead')
                        ->required(fn (Get $get): bool => $get('status') === 'lead'),
                    Forms\Components\Textarea::make('follow_up_note')
                        ->label('Nākamās saziņas piezīme')
                        ->rows(3)
                        ->maxLength(1000)
                        ->columnSpanFull()
                        ->visible(fn (Get $get): bool => $get('status') === 'lead'),
                    Forms\Components\Checkbox::make('greetings_enabled')
                        ->label('Klients var saņemt apsveikumus un paziņojumus (GDPR piekrišana)')
                        ->inline()
                        ->default(false)
                        ->columnSpanFull(),
                ]),
                Grid::make(1)->columnSpan(1)->schema([
                    Forms\Components\Textarea::make('notes_md')->label('Piezīmes')->rows(8),
                    // Proven property pattern: files upload instantly to permanent
                    // storage through the upload endpoint, so they can never be lost
                    // the way the plain FileUpload + autosave combo did.
                    AttachmentsGrid::make('attachments')
                        ->label('Pielikumi')
                        ->helperText('Atļautie failu tipi: '.implode(', ', config('attachments.accepted_mimes'))
                            .' - maksimālais izmērs: '.(int) (config('attachments.max_size_kb') / 1024).' MB')
                        ->reorderable(false)
                        ->multiselect(false)
                        ->deletable()
                        ->sendable()
                        ->addButtonAlignRight(),
                ]),
            ]),

            Section::make('Pircēja vēlmes')
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 2])
                ->collapsible()
                ->collapsed()
                ->schema([
                    Forms\Components\Select::make('buyer_status')
                        ->label('Pircēja statuss')
                        ->options(Client::BUYER_STATUSES)
                        ->placeholder('Nav norādīts'),
                    Forms\Components\Select::make('buyer_property_types')
                        ->label('Īpašuma veids')
                        ->options(CrmProperty::CATEGORIES)
                        ->multiple()
                        ->searchable(),
                    Forms\Components\TagsInput::make('buyer_locations')
                        ->label('Lokācijas')
                        ->placeholder('Pilsēta, novads, pagasts...')
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('buyer_budget_min')
                        ->label('Budžets no (€)')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('€'),
                    Forms\Components\TextInput::make('buyer_budget_max')
                        ->label('Budžets līdz (€)')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('€'),
                    Forms\Components\TextInput::make('buyer_area_min')
                        ->label('Platība no (m²)')
                        ->numeric()
                        ->minValue(0),
                    Forms\Components\TextInput::make('buyer_area_max')
                        ->label('Platība līdz (m²)')
                        ->numeric()
                        ->minValue(0),
                    Forms\Components\Toggle::make('buyer_bank_financing')
                        ->label('Bankas finansējums')
                        ->live(),
                    Forms\Components\Toggle::make('buyer_bank_approved')
                        ->label('Bankas apstiprinājums jau ir')
                        ->visible(fn (Get $get): bool => (bool) $get('buyer_bank_financing')),
                    Forms\Components\Textarea::make('buyer_extra_wishes')
                        ->label('Papildu vēlmes')
                        ->rows(2)
                        ->maxLength(2000)
                        ->columnSpanFull(),
                    Forms\Components\Checkbox::make('buyer_consent_at')
                        ->label('Klients piekrīt datu apstrādei un piedāvājumu saņemšanai')
                        ->inline()
                        ->formatStateUsing(fn ($state): bool => filled($state))
                        ->dehydrateStateUsing(fn (bool $state, ?Client $record = null): mixed => $state
                            ? ($record?->buyer_consent_at ?? now())
                            : null)
                        ->columnSpanFull(),
                ]),

            Section::make('Juridiskās personas dati')
                ->columnSpanFull()
                ->columns(2)
                ->visible(fn (Get $get): bool => $get('person_type') === 'juridiska')
                ->schema([
                    Fieldset::make('Pilnvarotā persona')->columns(2)->schema([
                        Forms\Components\TextInput::make('legal_representative.name')->label('Vārds, uzvārds')->maxLength(255),
                        Forms\Components\TextInput::make('legal_representative.personas_kods')->label('Personas kods')->maxLength(20),
                        Forms\Components\TextInput::make('legal_representative.address')->label('Adrese')->maxLength(255),
                        PhoneInput::make('legal_representative.phone')->label('Tālrunis')->maxLength(20),
                        Forms\Components\TextInput::make('legal_representative.email')->label('E-pasts')->email()->maxLength(255)->columnSpanFull(),
                    ]),
                    Fieldset::make('Kontaktpersona')->columns(2)->schema([
                        Forms\Components\TextInput::make('contact_person.name')->label('Vārds, uzvārds')->maxLength(255),
                        Forms\Components\TextInput::make('contact_person.personas_kods')->label('Personas kods')->maxLength(20),
                        Forms\Components\TextInput::make('contact_person.address')->label('Adrese')->maxLength(255),
                        PhoneInput::make('contact_person.phone')->label('Tālrunis')->maxLength(20),
                        Forms\Components\TextInput::make('contact_person.email')->label('E-pasts')->email()->maxLength(255)->columnSpanFull(),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        // Bulk delete depends on the active tab: on "Dzēstie" the rows are
        // already trashed, so only a permanent delete makes sense.
        $trashSelected = Actions\DeleteBulkAction::make('trash_selected')
            ->label('Dzēst')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Pārvietot izvēlētos klientus uz "Dzēstie"?')
            ->modalDescription('Klienti paliks sadaļā "Dzēstie" un būs atjaunojami.')
            ->modalSubmitActionLabel('Dzēst')
            ->before(fn (Actions\DeleteBulkAction $action) => static::warnAboutLaimigs($action))
            ->deselectRecordsAfterCompletion();
        $trashSelected->visible(fn (): bool => ($trashSelected->getLivewire()?->activeTab ?? 'active') !== 'deleted');

        $forceDeleteSelected = Actions\ForceDeleteBulkAction::make('force_delete_selected')
            ->label('Izdzēst neatgriezeniski')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Vai tiešām neatgriezeniski dzēst izvēlētos klientus?')
            ->modalDescription('Ieraksti tiks pilnībā izņemti no CRM, un tos vairs nevarēs atjaunot.')
            ->modalSubmitActionLabel('Izdzēst neatgriezeniski')
            ->before(fn (Actions\ForceDeleteBulkAction $action) => static::warnAboutLaimigs($action))
            ->deselectRecordsAfterCompletion();
        $forceDeleteSelected->visible(fn (): bool => ($forceDeleteSelected->getLivewire()?->activeTab ?? 'active') === 'deleted'
            && (auth()->user()?->can('manage') ?? false));

        return $table
            ->extraAttributes(['class' => 'pdc-clients-table'])
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Vārds')->searchable()->sortable()->weight('bold')
                    ->url(fn (Client $record) => $record->trashed() ? null : static::getUrl('view', ['record' => $record])),
                Tables\Columns\TextColumn::make('person_type')->label('Personas veids')->badge()->color('gray')->sortable()
                    ->formatStateUsing(fn ($state): string => Client::PERSON_TYPES[$state] ?? (string) $state),
                Tables\Columns\TextColumn::make('phone')->label('Tālrunis')->searchable()->sortable()
                    ->extraCellAttributes(['class' => 'pdc-nowrap'])
                    ->formatStateUsing(fn ($state) => PhoneFormat::display((string) $state)),
                Tables\Columns\TextColumn::make('email')->label('E-pasts')->searchable()->copyable()->sortable(),
                Tables\Columns\TextColumn::make('owner.name')->label('Aģents')->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('follow_up_at')
                    ->label('Nākamais saziņas datums')
                    ->date('d.m.Y')
                    ->placeholder('-')
                    ->sortable()
                    ->visible(fn (): bool => ($table->getLivewire()?->activeTab ?? 'active') === 'lead'),
                Tables\Columns\TextColumn::make('personas_kods')->label('Personas kods')->searchable()->sortable()->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('crm_properties_count')
                    ->counts('crmProperties')
                    ->label('Īpašumi')
                    ->sortable()
                    ->visible(fn (): bool => ($table->getLivewire()?->activeTab ?? 'active') !== 'lead'),
            ])
            ->filters([
                Tables\Filters\Filter::make('gdpr_pending')->label('Bez GDPR piekrišanas')->query(
                    fn ($query) => $query->whereNull('gdpr_consent_at')->whereNull('gdpr_erased_at')
                ),
                Tables\Filters\SelectFilter::make('owner_user_id')->label('Aģents')
                    ->relationship('owner', 'name', modifyQueryUsing: fn (EloquentBuilder $query) => $query->assignable())
                    ->visible(fn (): bool => auth()->user()?->can('manage') ?? false),
            ])
            ->actions([
                Actions\ActionGroup::make([
                    Actions\ViewAction::make()->label('Skatīt')->color('gray')
                        ->visible(fn (Client $record): bool => ! $record->trashed()),
                    Actions\Action::make('export_personal_data')
                        ->label('Eksportēt personas datus')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->visible(fn (Client $record): bool => ! $record->trashed() && (auth()->user()?->can('manage') ?? false))
                        ->action(function (Client $record) {
                            $url = URL::signedRoute(
                                'gdpr.export',
                                ['email' => $record->email]
                            );
                            Notification::make()
                                ->title('Eksporta saite izveidota')
                                ->body($url)
                                ->success()
                                ->send();
                        }),
                    Actions\Action::make('erase_personal_data')
                        ->label('Dzēst personas datus')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn (Client $record): bool => ! $record->trashed() && ! $record->gdpr_erased_at)
                        ->action(function (Client $record) {
                            $record->update([
                                'name' => '-',
                                'phone' => null,
                                'email' => null,
                                'source' => null,
                                'notes_md' => null,
                                'gdpr_erased_at' => now(),
                            ]);
                            Notification::make()
                                ->title('Klienta dati dzēsti')
                                ->warning()
                                ->send();
                        }),
                    Actions\DeleteAction::make()
                        ->label('Dzēst')
                        ->color('danger')
                        ->visible(fn (Client $record): bool => ! $record->trashed() && ! $record->isLaimigs())
                        ->modalHeading('Pārvietot klientu uz "Dzēstie"?')
                        ->modalDescription('Klients pazudīs no aktīvā saraksta, bet paliks sadaļā "Dzēstie" un būs atjaunojams.')
                        ->modalSubmitActionLabel('Dzēst'),
                    Actions\RestoreAction::make()
                        ->label('Atjaunot')
                        ->color('gray')
                        ->visible(fn (Client $record): bool => $record->trashed())
                        ->modalHeading('Atjaunot klientu?')
                        ->modalDescription('Klients atgriezīsies aktīvajā sarakstā.')
                        ->modalSubmitActionLabel('Atjaunot'),
                    Actions\ForceDeleteAction::make()
                        ->label('Izdzēst neatgriezeniski')
                        ->color('danger')
                        ->visible(fn (Client $record): bool => $record->trashed() && ! $record->isLaimigs() && (auth()->user()?->can('manage') ?? false))
                        ->modalHeading('Vai tiešām neatgriezeniski dzēst šo klientu?')
                        ->modalDescription('Klients un visi ar to saistītie CRM dati tiks pilnībā izņemti no CRM. To vairs nevarēs atjaunot.')
                        ->modalSubmitActionLabel('Izdzēst neatgriezeniski'),
                ])->color('gray'),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    $trashSelected,
                    $forceDeleteSelected,
                ]),
            ])
            ->recordUrl(fn (Client $record): ?string => $record->trashed() ? null : static::getUrl('view', ['record' => $record]))
            ->defaultSort('updated_at', 'desc');
    }

    /** Brīdina, ja starp izvēlētajiem ir "Laimīgie" klienti, kurus dzēst nevar. */
    protected static function warnAboutLaimigs(Actions\BulkAction $action): void
    {
        if ($action->getSelectedRecords()->contains(fn (Client $record): bool => $record->isLaimigs())) {
            Notification::make()
                ->title('"Laimīgos" klientus dzēst nevar')
                ->body('Klienti ar noslēgtu darījumu netiek dzēsti.')
                ->warning()
                ->send();
        }
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\CrmPropertiesAsSellerRelationManager::class,
            RelationManagers\CrmPropertiesAsBuyerRelationManager::class,
            RelationManagers\ViewingsRelationManager::class,
            RelationManagers\TasksRelationManager::class,
            RelationManagers\WpformEntriesRelationManager::class,
            RelationManagers\GreetingLogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClients::route('/'),
            'create' => Pages\CreateClient::route('/create'),
            'view' => Pages\ViewClient::route('/{record}'),
            'edit' => Pages\EditClient::route('/{record}/edit'),
        ];
    }
}
