<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Actions\LawyerDocumentAction;
use App\Filament\Admin\Resources\CrmPropertyResource\Pages;
use App\Filament\Admin\Resources\CrmPropertyResource\RelationManagers\ClientsRelationManager;
use App\Filament\Forms\Components\AttachmentsGrid;
use App\Models\Client;
use App\Models\CrmProperty;
use App\Models\EmailLog;
use App\Services\AgentReports\AgentReportingService;
use App\Services\Ai\DescriptionGenerator;
use App\Support\AgentField;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use UnitEnum;

class CrmPropertyResource extends Resource
{
    public static function canAccess(): bool
    {
        return ! (auth()->user()?->isStudent() ?? false);
    }

    protected static ?string $model = CrmProperty::class;

    protected static ?string $slug = 'properties';

    protected static ?string $recordRouteKeyName = 'slug';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationLabel = 'Īpašumi';

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?string $modelLabel = 'Īpašums';

    protected static ?string $pluralModelLabel = 'Īpašumi';

    protected static ?int $navigationSort = 20;

    // Aģenti redz TIKAI savus īpašumus - arī atverot tiešu URL (edit/view
    // maršrutu binding izmanto šo pašu vaicājumu).
    public static function getEloquentQuery(): EloquentBuilder
    {
        $user = auth()->user();

        // Fotogrāfs redz visus īpašumus (jāvar pievienot bildes jebkuram),
        // aģents - tikai savus.
        return parent::getEloquentQuery()->when(
            ! $user?->can('manage') && ! $user?->isPhoto(),
            fn ($query) => $query->where('owner_user_id', auth()->id()),
        );
    }

    public static function form(Schema $schema): Schema
    {
        // "photo" loma drīkst rediģēt nosaukumu, kategoriju un galeriju -
        // pārējie lauki formā vispār netiek parādīti. Kategorija ir obligāta
        // arī fotogrāfa izveidotajam īpašumam.
        if (auth()->user()?->isPhoto()) {
            return $schema->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Nosaukums')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                Forms\Components\Select::make('category')
                    ->label('Kategorija')
                    ->options(CrmProperty::CATEGORIES)
                    ->required()
                    ->searchable()
                    ->validationMessages([
                        'required' => 'Kategorija ir obligāts lauks.',
                    ]),

                Section::make('Galerija')->columnSpanFull()->schema([
                    AttachmentsGrid::make('attachments')
                        ->label('Fotogrāfijas un plānojumi')
                        ->hiddenLabel()
                        ->helperText('Atļautie failu tipi: '.implode(', ', config('attachments.accepted_mimes'))
                            .' - maksimālais izmērs: '.(int) (config('attachments.max_size_kb') / 1024).' MB')
                        ->reorderable()
                        ->deletable()
                        ->multiselect()
                        ->downloadable()
                        ->gallery()
                        ->collection('gallery')
                        ->columnSpanFull(),

                    Forms\Components\Hidden::make('attachment_original_names')->default([]),
                ])->columnSpanFull(),
            ]);
        }

        return $schema->schema([
            Grid::make(['default' => 1, 'lg' => 2])->schema([
                Section::make('Pamatdati')->columns(['default' => 1, 'md' => 2])->schema([
                    Forms\Components\TextInput::make('title')
                        ->label('Nosaukums')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\Select::make('status')
                        ->label('Statuss')
                        ->options(CrmProperty::STATUSES)
                        // Jauns īpašums sākas kā Pārdošanā (WP pusē tas
                        // kartējas uz post_status 'publish' un ir redzams
                        // mājaslapā); melnrakstu jāizvēlas manuāli.
                        ->default('published')
                        ->required()
                        ->live(),

                    Forms\Components\DatePicker::make('sale_started_at')
                        ->label('Pārdošanas sākuma datums')
                        ->native(false)
                        ->displayFormat('d.m.Y')
                        ->required()
                        ->validationMessages([
                            'required' => 'Pārdošanas sākuma datums ir obligāts lauks.',
                        ]),

                    Forms\Components\Select::make('partnership_months')
                        ->label('Sadarbības līguma periods')
                        ->options(CrmProperty::PARTNERSHIP_PERIODS)
                        ->placeholder('Nav norādīts')
                        ->native(false)
                        ->required()
                        ->validationMessages([
                            'required' => 'Sadarbības līguma periods ir obligāts lauks.',
                        ])
                        // Aģenta lauks (blakus kolonnā) nav redzams ne-adminiem;
                        // tad šis lauks aizņem visu rindu.
                        ->columnSpan(['default' => AgentField::siblingSpan()]),

                    Forms\Components\Select::make('category')
                        ->label('Kategorija')
                        ->options(CrmProperty::CATEGORIES)
                        ->required()
                        ->searchable()
                        ->validationMessages([
                            'required' => 'Kategorija ir obligāts lauks.',
                        ]),

                    // Cena nav obligāta: bez tās vietnē rāda "Cena pēc
                    // pieprasījuma" (skat. CrmProperty::price_display).
                    Forms\Components\TextInput::make('price_eur')
                        ->label('Cena (€)')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('€'),

                    Forms\Components\Checkbox::make('is_featured')
                        ->label('Izcelts īpašums')
                        ->visible(fn (): bool => auth()->user()?->can('manage') ?? false)
                        ->columnSpanFull(),

                    Forms\Components\Select::make('lead_source')
                        ->label('Pieteikuma avots')
                        ->options(CrmProperty::LEAD_SOURCES)
                        ->default('internal')
                        ->required()
                        ->live()
                        ->afterStateUpdated(function ($state, Set $set): void {
                            if ($state !== 'external') {
                                $set('lead_source_name', null);
                                $set('lead_source_commission', null);
                            }
                        })
                        ->columnSpanFull(),

                    // Ārējam avotam rāda pašu avotu: tā nosaukumu un komisiju.
                    // Vienā rindā uz galda, katrs savā rindā mobilajā.
                    Grid::make(['default' => 1, 'md' => 2])
                        ->columnSpanFull()
                        ->visible(fn (Get $get): bool => $get('lead_source') === 'external')
                        ->schema([
                            Forms\Components\TextInput::make('lead_source_name')
                                ->label('Avota nosaukums')
                                ->placeholder('Norādi avota nosaukumu')
                                ->maxLength(255)
                                ->required(fn (Get $get): bool => $get('lead_source') === 'external'),
                            Forms\Components\TextInput::make('lead_source_commission')
                                ->label('Avota komisija (%)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->suffix('%')
                                ->placeholder('Norādi komisiju'),
                        ]),

                    Grid::make(['default' => 1, 'md' => 2])
                        ->columnSpanFull()
                        ->visible(fn (Get $get): bool => $get('status') === 'sold')
                        ->schema([
                            Forms\Components\TextInput::make('final_price_eur')
                                ->label('Gala cena (€)')
                                ->numeric()
                                ->minValue(0)
                                ->prefix('€')
                                ->placeholder('Ievadi gala cenu')
                                // Obligāti, tiklīdz statuss ir "Pārdots" - gan
                                // šeit, gan ātrajā darbībā "Pārdots".
                                ->required(fn (Get $get): bool => $get('status') === 'sold')
                                ->validationMessages([
                                    'required' => 'Gala cena ir obligāta, atzīmējot īpašumu kā pārdotu.',
                                ])
                                ->live(onBlur: false),
                            Forms\Components\TextInput::make('commission_eur')
                                ->label('Komisija kopā (€)')
                                ->numeric()
                                ->minValue(0)
                                ->prefix('€')
                                ->placeholder('Ievadi komisiju')
                                ->required(fn (Get $get): bool => $get('status') === 'sold')
                                ->validationMessages([
                                    'required' => 'Komisijas summa ir obligāta, atzīmējot īpašumu kā pārdotu.',
                                ])
                                ->live(onBlur: false),
                            Forms\Components\Placeholder::make('commission_percent_display')
                                ->label('Komisija %')
                                ->content(function (Get $get): string {
                                    $final = (float) ($get('final_price_eur') ?? 0);
                                    $comm = (float) ($get('commission_eur') ?? 0);
                                    if ($final <= 0 || $comm <= 0) {
                                        return '-';
                                    }
                                    $percent = $comm / $final * 100;

                                    return number_format($percent, 2, ',', ' ').' %';
                                }),
                            Forms\Components\DatePicker::make('commission_received_at')
                                ->label('Komisijas saņemšanas datums')
                                ->native(false)
                                ->displayFormat('d.m.Y')
                                ->default(fn (): string => now()->toDateString())
                                ->required(fn (Get $get): bool => $get('status') === 'sold')
                                ->helperText('Ja komisija saņemta vēlāk, nomaini datumu.')
                                ->validationMessages([
                                    'required' => 'Komisijas saņemšanas datums ir obligāts, atzīmējot īpašumu kā pārdotu.',
                                ]),
                            Forms\Components\TextInput::make('agent_commission_percent')
                                ->label('Aģenta daļa (%)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->suffix('%')
                                ->placeholder(fn (Get $get): string => 'Automātiski pēc līmeņa')
                                ->default(function (?CrmProperty $record): ?float {
                                    if (! $record) {
                                        return null;
                                    }

                                    return $record->agent_commission_percent !== null
                                        ? (float) $record->agent_commission_percent
                                        : ($record->owner ? app(AgentReportingService::class)->effectivePercentFor($record->owner, $record->commission_received_at) : null);
                                })
                                ->disabled(fn (string $operation): bool => $operation !== 'view' && ! (auth()->user()?->can('manage') ?? false))
                                ->helperText(fn (?CrmProperty $record): ?string => $record?->owner && $record->agent_commission_percent === null
                                    ? 'Automātiski piesakās: '.rtrim(rtrim(number_format(app(AgentReportingService::class)->effectivePercentFor($record->owner, $record->commission_received_at), 2, ',', ' '), '0'), ',').' %'
                                    : null),
                        ]),

                    Forms\Components\Select::make('owner_user_id')
                        ->label('Aģents')
                        ->relationship('owner', 'name', modifyQueryUsing: fn (EloquentBuilder $query) => $query->assignable())
                        ->searchable()
                        ->preload()
                        ->optionsLimit(20)
                        ->visible(AgentField::visible())
                        ->disabled(AgentField::disabled()),

                    // Jaunu īpašumu nevar izveidot bez pārdevēja. Rediģēšanas
                    // laikā pārdevēju pārvalda ar "Piesaistīt pārdevēju" /
                    // "Piesaistītie klienti" sadaļu, tāpēc lauks ir tikai
                    // izveides formā.
                    Forms\Components\Select::make('seller_client_id')
                        ->label('Pārdevējs')
                        ->required()
                        ->searchable()
                        ->visible(fn (string $operation): bool => $operation === 'create')
                        ->options(fn (): array => Client::query()->orderBy('name')->limit(20)->pluck('name', 'id')->all())
                        ->getSearchResultsUsing(fn (string $search): array => Client::query()
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->limit(20)
                            ->pluck('name', 'id')
                            ->all())
                        ->getOptionLabelUsing(fn ($value): ?string => Client::find($value)?->name)
                        ->suffixAction(
                            Actions\Action::make('create_seller_client')
                                ->icon('heroicon-o-plus')
                                ->tooltip('Izveidot jaunu klientu')
                                ->url(fn (): string => ClientResource::getUrl('create'))
                                ->openUrlInNewTab()
                        )
                        ->validationMessages([
                            'required' => 'Pārdevējs ir obligāts - īpašumu nevar izveidot bez pārdevēja.',
                        ])
                        ->columnSpanFull(),
                ])->columnSpan(1),

                Section::make('Īpašuma dati')->columns(['default' => 1, 'md' => 2])->schema([
                    Forms\Components\TextInput::make('beds')->label('Istabas')->numeric(),
                    Forms\Components\TextInput::make('baths')->label('Vannas istabas')->numeric(),
                    Forms\Components\TextInput::make('size_m2')->label('Platība (m²)')->numeric(),
                    Forms\Components\TextInput::make('land_m2')->label('Zemes platība (m²)')->numeric(),
                    Forms\Components\TextInput::make('kadastra_nr')
                        ->label('Kadastra nr.')
                        // Kadastre nav prasīts dzēšanas plūsmai - statuss "Dzēsts"
                        // jāvar saglabāt bez kadastra numura (CRM 2.1, #4).
                        ->required(fn (Get $get): bool => ($get('status') ?? '') !== 'deleted')
                        ->string()
                        ->maxLength(11)
                        ->minLength(11)
                        ->rules(['regex:/^\d{11}$/'])
                        // NOTE: do NOT add an x-on:paste handler that calls
                        // preventDefault() and assigns $el.value - programmatic
                        // assignment never fires an `input` event, so Livewire's
                        // wire:model never syncs the pasted value and Save fails
                        // with "Kadastra nr. ir obligāts lauks" while the input
                        // visibly holds 11 digits. The input handler below
                        // already strips/slices whatever paste inserts.
                        ->extraInputAttributes([
                            'maxlength' => 11,
                            'inputmode' => 'numeric',
                            'autocomplete' => 'off',
                            'x-on:input' => 'let v = $el.value.replace(/\\D/g, \'\').slice(0, 11); if (v !== $el.value) { $el.value = v; }',
                        ])
                        ->placeholder('01000250003')
                        // Belt & braces: normalize server-side too, so even if
                        // the browser state somehow holds formatted input
                        // (spaces, dashes), validation sees exactly the digits.
                        ->mutateStateForValidationUsing(fn ($state): ?string => filled($state) ? preg_replace('/\D/', '', (string) $state) : $state)
                        ->dehydrateStateUsing(fn ($state): ?string => filled($state) ? preg_replace('/\D/', '', (string) $state) : null)
                        ->validationMessages([
                            'required' => 'Kadastra nr. ir obligāts lauks.',
                            'regex' => 'Kadastra nr. jābūt tieši 11 cipariem.',
                            'min' => 'Kadastra nr. jābūt tieši 11 cipariem.',
                            'max' => 'Kadastra nr. nedrīkst pārsniegt 11 ciparus.',
                        ])
                        ->columnSpanFull(),
                ])->columnSpan(1),
            ])->columnSpanFull(),

            Section::make('Atrašanās vieta')->columns(['default' => 1, 'md' => 2])->schema([
                Forms\Components\TextInput::make('address')
                    ->label('Adrese')
                    ->maxLength(255)
                    ->required()
                    ->placeholder('Sāciet rakstīt un izvēlieties adresi no ieteikumiem')
                    ->extraInputAttributes(['id' => 'pdc-crm-address-input'])
                    ->validationMessages([
                        'required' => 'Adrese ir obligāts lauks.',
                    ]),

                Forms\Components\TextInput::make('city')
                    ->label('Pilsēta/rajons')
                    ->maxLength(128)
                    ->required()
                    ->validationMessages([
                        'required' => 'Pilsēta/rajons ir obligāts lauks.',
                    ]),

                Forms\Components\Hidden::make('lat')
                    ->required()
                    ->validationMessages([
                        'required' => 'Iezīmējiet precīzu atrašanās vietu kartē.',
                    ]),
                Forms\Components\Hidden::make('lng')
                    ->required(),
                Forms\Components\Hidden::make('zip'),
                View::make('filament.forms.components.google-maps-picker')
                    ->columnSpanFull()
                    ->viewData([
                        'latField' => 'lat',
                        'lngField' => 'lng',
                        'cityField' => 'city',
                        'addressField' => 'address',
                        'zipField' => 'zip',
                        'addressInputId' => 'pdc-crm-address-input',
                    ]),
            ])->columnSpanFull(),

            Section::make('Apraksts')
                ->columnSpanFull()
                ->headerActions([
                    // Standarta Filament modāls ar CRM datu pārskatu un
                    // 4 papildu ievadēm - zaļa poga WYSIWYG bloka galvenē.
                    // CRM 2.2: modāls rāda "Informācija no CRM" (automātiski
                    // savāktie dati), lai aģentam nav jādomā, kur ko ievadīt.
                    Actions\Action::make('ai_generator')
                        ->visible(fn (): bool => DescriptionGenerator::provider() !== null)
                        ->label('AI ģenerēt aprakstu')
                        ->icon('heroicon-o-sparkles')
                        ->extraAttributes([':disabled' => '$wire.aiGenerating'])
                        ->color('primary')
                        ->modalHeading('AI īpašuma apraksta ģenerators')
                        ->modalSubmitActionLabel('Ģenerēt aprakstu')
                        ->form([
                            Forms\Components\Placeholder::make('crm_info')
                                ->hiddenLabel()
                                ->content(fn ($livewire, ?CrmProperty $record) => view('filament.forms.components.ai-crm-info', [
                                    'rows' => self::aiCrmInfoRows(is_array($livewire->data ?? null) ? $livewire->data : [], $record),
                                ])),
                            Forms\Components\Textarea::make('advantages')
                                ->label('Priekšrocības')
                                ->rows(3)
                                ->extraInputAttributes([':disabled' => '$wire.aiGenerating'])
                                ->helperText('Galvenais pārdošanas akcents; 3-7 svarīgākās priekšrocības; teritorija (pagalms, dārzs, žogs, piebraucamais ceļš, ainava); apkārtne (attālumi, veikali, skolas, transports, ezers/mežs).'),
                            Forms\Components\Textarea::make('technical')
                                ->label('Tehniskā informācija')
                                ->rows(3)
                                ->extraInputAttributes([':disabled' => '$wire.aiGenerating'])
                                ->helperText('Stāvu skaits, papildu platības; būvniecības/renovācijas gads, stāvoklis, dokumentācija; telpas (virtuve, pirts, garāža u.c.); komunikācijas; apkure, patēriņš, izmaksas; konstrukcija (sienas, jumts, logi, siltinājums).'),
                            Forms\Components\Textarea::make('investment')
                                ->label('Investīciju potenciāls')
                                ->rows(3)
                                ->extraInputAttributes([':disabled' => '$wire.aiGenerating'])
                                ->helperText('Cena apspriežama, steidzama pārdošana, pirmā iemaksa, maksājumu grafiks, hipotēka/Altum, citi nosacījumi; pārdošanas iemesls (tikai ja patiess).'),
                            Forms\Components\Textarea::make('extra')
                                ->label('Papildu informācija')
                                ->rows(3)
                                ->extraInputAttributes([':disabled' => '$wire.aiGenerating'])
                                ->helperText('Viss pārējais svarīgais + vēlamais kontakta veids / noslēguma akcents.'),
                        ])
                        ->fillForm(fn (?CrmProperty $record): array => [
                            'advantages' => $record?->ai_notes['advantages'] ?? null,
                            'technical' => $record?->ai_notes['technical'] ?? null,
                            'investment' => $record?->ai_notes['investment'] ?? null,
                            'extra' => $record?->ai_notes['extra'] ?? null,
                        ])
                        ->action(fn (array $data, $livewire) => $livewire->runAiGenerator($data)),
                    // Rezultātu popup ar iepriekš ģenerētajiem un saglabātajiem
                    // tekstiem (popup aizvēršana tos nesamazina).
                    Actions\Action::make('ai_saved_result')
                        ->visible(fn (?CrmProperty $record): bool => DescriptionGenerator::provider() !== null
                            && filled($record?->ai_result))
                        ->label('Sagatavotie teksti')
                        ->color('gray')
                        ->action(fn ($livewire) => $livewire->showSavedAiResult()),
                    // Rezerves šablona ģenerators - redzams tikai, ja nav
                    // konfigurēta neviena AI atslēga (GEMINI/OPENAI).
                    Actions\Action::make('ai_generate_description')
                        ->visible(fn (): bool => blank(config('services.gemini.key')) && blank(config('services.openai.key')))
                        ->label('Ģenerēt (šablonā)')
                        ->icon('heroicon-o-sparkles')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalHeading('Ģenerēt aprakstu ar šablonu (bez AI)')
                        ->modalDescription('Tiks izveidots īpašuma apraksts latviešu un angļu valodā no šablona.')
                        ->modalSubmitActionLabel('Ģenerēt')
                        ->action(function (Get $get, Set $set): void {
                            $category = (string) ($get('data.category') ?? 'īpašums');
                            $city = (string) ($get('data.city') ?? '');
                            $address = (string) ($get('data.address') ?? '');
                            $price = (float) ($get('data.price_eur') ?? 0);
                            $beds = (int) ($get('data.beds') ?? 0);
                            $baths = (int) ($get('data.baths') ?? 0);
                            $size = (int) ($get('size_m2') ?? 0);
                            $land = (int) ($get('land_m2') ?? 0);
                            $kadastra = (string) ($get('data.kadastra_nr') ?? '');
                            $status = (string) ($get('data.status') ?? '');
                            $leadSource = (string) ($get('data.lead_source') ?? '');
                            $leadOwner = (string) ($get('data.lead_source_name') ?? '');
                            $finalPrice = (float) ($get('data.final_price_eur') ?? 0);
                            $commission = (float) ($get('data.commission_eur') ?? 0);
                            $title = (string) ($get('data.title') ?? $category);
                            $city = (string) ($get('data.city') ?? '');
                            $address = (string) ($get('data.address') ?? '');
                            $price = (float) ($get('data.price_eur') ?? 0);
                            $beds = (int) ($get('data.beds') ?? 0);
                            $baths = (int) ($get('data.baths') ?? 0);
                            $size = (int) ($get('size_m2') ?? 0);
                            $land = (int) ($get('land_m2') ?? 0);
                            $kadastra = (string) ($get('data.kadastra_nr') ?? '');
                            $status = (string) ($get('data.status') ?? '');
                            $leadSource = (string) ($get('data.lead_source') ?? '');
                            $leadOwner = (string) ($get('data.lead_source_name') ?? '');
                            $finalPrice = (float) ($get('data.final_price_eur') ?? 0);
                            $commission = (float) ($get('data.commission_eur') ?? 0);
                            $title = (string) ($get('data.title') ?? $category);

                            $type = strtolower($category);
                            $locParts = array_filter([$city, $address]);
                            $locText = $locParts ? ' - '.implode(', ', $locParts) : '';

                            $feat = [];
                            if ($beds > 0) {
                                $feat[] = $beds.' ist.';
                            }
                            if ($baths > 0) {
                                $feat[] = $baths.' vannas ist.';
                            }
                            if ($size > 0) {
                                $feat[] = $size.' m²';
                            }
                            if ($land > 0) {
                                $feat[] = 'zeme '.$land.' m²';
                            }
                            if ($kadastra) {
                                $feat[] = 'kadastra nr. '.$kadastra;
                            }
                            if ($leadSource) {
                                $feat[] = 'avots: '.$leadSource;
                            }
                            if ($leadOwner) {
                                $feat[] = 'avota nosaukums: '.$leadOwner;
                            }
                            if ($finalPrice > 0) {
                                $feat[] = 'gala cena: '.number_format($finalPrice, 0, ',', ' ').' €';
                            }
                            if ($commission > 0) {
                                $feat[] = 'komisija: '.number_format($commission, 0, ',', ' ').' €';
                            }
                            $featText = $feat ? implode(' - ', $feat) : '';

                            if ($status === 'sold') {
                                $prefix = 'Pārdots';
                            } elseif ($status === 'reserved') {
                                $prefix = 'Rezervēts';
                            } elseif ($status === 'published') {
                                $prefix = 'Pārdošanā';
                            } else {
                                $prefix = 'Piedāvājam';
                            }

                            // --- LV (bagātīgāks šablons) ---
                            $lvLines = [];
                            $lvLines[] = Str::ucfirst($prefix).' '.strtolower($type).$locText.($featText ? '. '.$featText.'.' : '.');
                            $lvLines[] = '';
                            $lvLines[] = $title ? '“'.$title.'” - mājīgs un pārdomāts piedāvājums, kas piemērots gan dzīvošanai, gan investīcijai.' : '';
                            if ($price > 0) {
                                $lvLines[] = 'Cena: '.number_format($price, 0, ',', ' ').' €.';
                                $lvLines[] = '';
                            }
                            $lvLines[] = 'Īpašums izceļas ar labu atrašanās vietu, sakārtotu dokumentāciju un iespēju pielāgot telpas savām vajadzībām. Plašāks apraksts un foto - pielikumos.';
                            $lvLines[] = '';
                            $lvLines[] = 'Interesē šis īpašums? Sazinies ar mums, lai pieteiktu apskati un uzzinātu vairāk!';
                            $lvLines[] = '';
                            $lvLines[] = config('app.name', 'Real Estate CRM').' - nekustamo īpašumu aģentūra.';
                            $lvText = implode("\n", array_filter($lvLines, fn ($l) => $l !== null));

                            // --- EN: pure template (no MyMemory call - was rate-limited) ---
                            $typeEn = match (strtolower($category)) {
                                'dzīvoklis' => 'apartment',
                                'māja' => 'house',
                                'zeme' => 'land plot',
                                'mežs' => 'forest',
                                'lauksaimniecības zeme' => 'agricultural land',
                                'komerciāls' => 'commercial property',
                                default => 'property',
                            };
                            $prefixEn = match ($status) {
                                'sold' => 'Sold',
                                'reserved' => 'Reserved',
                                'published' => 'For sale',
                                'deleted' => 'Withdrawn',
                                default => 'Offered',
                            };
                            $enLines = [];
                            $enLines[] = $prefixEn.': '.$typeEn.($city ? ' in '.$city : '').($featText ? '. '.$featText.'.' : '.');
                            $enLines[] = '';
                            if ($title) {
                                $enLines[] = '"'.$title.'" - a well-planned property suitable for living or investment.';
                            }
                            if ($price > 0) {
                                $enLines[] = 'Price: EUR '.number_format($price, 0, ',', ' ').'.';
                                $enLines[] = '';
                            }
                            $enLines[] = 'The property benefits from a good location, tidy documentation and a flexible layout. See more details and photos in the attachments.';
                            $enLines[] = '';
                            $enLines[] = 'Interested? Get in touch to schedule a viewing!';
                            $enLines[] = '';
                            $enLines[] = config('app.name', 'Real Estate CRM').' - real estate agency.';
                            $enText = implode("\n", array_filter($enLines, fn ($l) => $l !== null));

                            $html = '<p><strong>[LV]</strong><br>'.nl2br(e($lvText)).'</p>'
                                .'<p><strong>[EN]</strong><br>'.nl2br(e($enText)).'</p>';

                            $set('description', $html);
                        }),
                ])
                ->schema([
                    Tabs::make()
                        ->extraAttributes(['class' => 'pdc-desc-tabs'])
                        ->tabs([
                            Tab::make('Apraksts')
                                ->icon('heroicon-o-pencil-square')
                                ->schema([
                                    Forms\Components\RichEditor::make('description')
                                        ->hiddenLabel()
                                        ->extraInputAttributes(['style' => 'min-height: 280px'])
                                        ->columnSpanFull(),
                                ]),
                            Tab::make('Versijas')
                                ->icon('heroicon-o-clock')
                                ->badge(fn (?CrmProperty $record): ?string => $record ? (string) $record->descriptionRevisions()->count() : null)
                                ->visible(fn (?CrmProperty $record): bool => $record?->descriptionRevisions()->exists() ?? false)
                                ->schema([
                                    View::make('filament.forms.components.description-revisions')
                                        ->columnSpanFull(),
                                ]),
                        ])
                        ->columnSpanFull(),

                    // Rezultātu popup (Kopēt / Ievietot / variantu pogas). Ievades
                    // modālā ir Apraksts sekcijas galvenes AI darbība.
                    View::make('filament.forms.components.ai-generator-panel')
                        ->columnSpanFull(),
                ])->columnSpanFull(),

            Section::make('Galerija')->columnSpanFull()->schema([
                AttachmentsGrid::make('attachments')
                    ->label('Fotogrāfijas un plānojumi')
                    ->hiddenLabel()
                    ->reorderable()
                    ->deletable()
                    ->multiselect()
                    ->downloadable()
                    ->gallery()
                    ->collection('gallery')
                    ->columnSpanFull(),

                Forms\Components\Hidden::make('attachment_original_names')
                    ->default([]),
            ])->columnSpanFull(),

            Section::make('Pielikumi')->columnSpanFull()->schema([
                AttachmentsGrid::make('attachments_documents')
                    ->label('Dokumenti')
                    ->hiddenLabel()
                    ->helperText('Atļautie failu tipi: '.implode(', ', config('attachments.accepted_mimes'))
                        .' - maksimālais izmērs: '.(int) (config('attachments.max_size_kb') / 1024).' MB - Pases kopijas, zemesgrāmatas, līgumi, pilnvaras u.c. - var nosūtīt arī ar e-pastu saistītajam klientam.')
                    ->reorderable(false)
                    ->multiselect(false)
                    ->deletable()
                    ->collection('documents')
                    ->propertySendable()
                    ->columnSpanFull(),

                Forms\Components\Hidden::make('attachment_original_names_documents')
                    ->default([]),
            ])->columnSpanFull(),
        ]);
    }

    /**
     * "Informācija no CRM" dati AI modālam (CRM 2.2): automātiski savāktie
     * īpašuma lauki no pašreizējās formas stāvokļa (ar kritumu uz saglabāto
     * ierakstu, ja formas lauks vēl nav aizpildīts - svarīgi Create lapā).
     *
     * @return array<string, string> tikai aizpildītie lauki
     */
    private static function aiCrmInfoRows(array $data, ?CrmProperty $record): array
    {
        $value = function (string $key) use ($data, $record) {
            $fromForm = array_key_exists($key, $data) && $data[$key] !== '' ? $data[$key] : null;

            return ($fromForm !== null && $fromForm !== '') ? $fromForm : ($record?->{$key} ?? null);
        };

        $rows = [
            'Nosaukums' => $value('title'),
            'Kategorija' => $value('category'),
            'Statuss' => CrmProperty::STATUSES[$value('status')] ?? null,
            'Cena' => ($price = $value('price_eur')) ? number_format((float) $price, 0, ',', ' ').' €' : null,
            'Istabas' => $value('beds'),
            'Vannas istabas' => $value('baths'),
            'Platība' => ($size = $value('size_m2')) ? ((string) $size).' m²' : null,
            'Zemes platība' => ($land = $value('land_m2')) ? ((string) $land).' m²' : null,
            'Kadastra nr.' => $value('kadastra_nr'),
            'Pilsēta/rajons' => $value('city'),
            'Adrese' => $value('address'),
        ];

        return array_filter($rows, fn ($v): bool => $v !== null && $v !== '');
    }

    /**
     * Ātrās darbības "Nosūtīt paldies" adresāts: pārdevējs (īpašuma
     * īpašnieks), ja tam ir e-pasts; citādi pirmais piesaistītais klients
     * ar e-pastu.
     */
    private static function thanksClient(CrmProperty $record): ?Client
    {
        return $record->clients()
            ->wherePivot('relation', 'seller')
            ->whereNotNull('email')->where('email', '!=', '')
            ->first()
            ?? $record->clients()
                ->whereNotNull('email')->where('email', '!=', '')
                ->first();
    }

    /** Vai pateicības e-pasts šim īpašumam jau nosūtīts (darbību žurnālā). */
    private static function thanksAlreadySent(CrmProperty $record): bool
    {
        $client = self::thanksClient($record);

        return $client !== null && $record->clientEmailSentAt($client->id) !== null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->extraAttributes(['class' => 'pdc-properties-table pdc-crm-table'])
            ->reorderable('sort_order')
            // The row order is the public listing order on /new/, so only
            // administrators may drag properties around; agents can still
            // click the column headers to sort their own view.
            ->authorizeReorder(fn (): bool => auth()->user()?->can('manage') ?? false)
            ->defaultSort('sort_order', 'asc')
            ->columns([
                Tables\Columns\ImageColumn::make('featured_thumb')
                    ->label('')
                    ->getStateUsing(function (CrmProperty $record) {
                        $first = $record->attachments()->orderBy('sort_order')->first();
                        if ($first) {
                            // serve the 400x300 thumb variant when available so the
                            // table does not download full-resolution images
                            return $first->thumbUrl();
                        }
                        $urls = $record->image_urls ?? [];

                        return is_array($urls) && ! empty($urls[0]) ? $urls[0] : null;
                    })
                    ->height(40)
                    ->width(60)
                    ->extraImgAttributes(['style' => 'border-radius: 4px;']),
                Tables\Columns\IconColumn::make('is_featured')
                    ->label('')
                    ->boolean()
                    ->getStateUsing(fn (CrmProperty $record): bool => (bool) $record->is_featured)
                    ->trueIcon('heroicon-s-star')
                    ->falseIcon('heroicon-o-star')
                    ->extraCellAttributes(fn (CrmProperty $record): array => [
                        'class' => $record->is_featured ? 'pdc-featured-yes pdc-featured-toggle' : 'pdc-featured-no pdc-featured-toggle',
                    ])
                    ->tooltip(fn (CrmProperty $record): string => $record->is_featured ? 'Izcelts īpašums - noklikšķiniet, lai noņemtu' : 'Nav izcelts - noklikšķiniet, lai izceltu')
                    ->visible(fn (): bool => auth()->user()?->can('manage') ?? false)
                    ->sortable()
                    ->action(function (CrmProperty $record): void {
                        $record->update(['is_featured' => ! $record->is_featured]);

                        Notification::make()
                            ->title($record->is_featured ? 'Īpašums izcelts' : 'Īpašums vairs nav izcelts')
                            ->success()
                            ->send();
                    }),
                Tables\Columns\TextColumn::make('title')->label('Nosaukums')->searchable()->sortable()->weight('bold')
                    ->url(fn (CrmProperty $record) => static::getUrl('view', ['record' => $record]))
                    ->description(fn (CrmProperty $record): ?string => $record->clients()
                        ->wherePivot('relation', 'seller')
                        ->first()?->name),
                Tables\Columns\TextColumn::make('category')->label('Kategorija')->sortable()
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('status')->label('Statuss')
                    ->badge()
                    ->sortable()
                    ->color('gray')
                    ->formatStateUsing(fn ($state) => CrmProperty::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('city')->label('Pilsēta/rajons')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('kadastra_nr')->label('Kadastra nr.')->sortable()
                    ->placeholder(fn ($state) => $state ? null : '-')
                    ->icon(fn ($state) => $state ? null : 'heroicon-o-exclamation-triangle')
                    ->iconColor('warning'),
                Tables\Columns\TextColumn::make('price_eur')->label('Cena')
                    ->state(fn (CrmProperty $record): ?float => (float) $record->price_eur > 0 ? (float) $record->price_eur : null)
                    ->money('EUR')
                    ->placeholder('Pēc pieprasījuma')
                    ->sortable()
                    ->extraCellAttributes(['class' => 'pdc-nowrap']),
                Tables\Columns\TextColumn::make('owner.name')->label('Aģents')->sortable(),
                Tables\Columns\TextColumn::make('updated_at')->label('Atjaunināts')->since()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('Statuss')->options(CrmProperty::STATUSES)->multiple()->preload()->searchable(),
                Tables\Filters\SelectFilter::make('category')->label('Kategorija')->options(CrmProperty::CATEGORIES)->multiple()->preload()->searchable(),
                Tables\Filters\SelectFilter::make('owner_user_id')->label('Aģents')
                    ->relationship('owner', 'name', modifyQueryUsing: fn (EloquentBuilder $query) => $query->assignable())
                    ->searchable()
                    ->preload()
                    ->visible(fn (): bool => auth()->user()?->can('manage') ?? false),
            ])
            ->filtersFormColumns(3)
            ->actions([
                Actions\ActionGroup::make([
                    // Ātrā darbība "Mainīt statusu": vienā modālī nomaina
                    // statusu. Katram statusam tiek prasīti tikai tam
                    // nepieciešamie lauki - "Pārdots" prasa gala cenu un
                    // komisiju (un izsauc svinību animāciju), pārējie tikai
                    // pašu statusu.
                    Actions\Action::make('change_status')
                        ->label('Mainīt statusu')
                        ->icon('heroicon-o-arrow-path')
                        ->color('gray')
                        ->visible(fn (CrmProperty $record): bool => $record->status !== 'deleted'
                            && ! auth()->user()?->isPhoto())
                        ->modalHeading('Mainīt statusu')
                        ->modalSubmitActionLabel('Saglabāt statusu')
                        ->form([
                            Forms\Components\Select::make('status')
                                ->label('Statuss')
                                ->options(array_diff_key(CrmProperty::STATUSES, ['deleted' => true]))
                                ->default(fn (CrmProperty $record): string => $record->status)
                                ->required()
                                ->live(),
                            // Gala cena un komisija parādās un kļūst obligātas
                            // tikai statusam "Pārdots" (tāpat kā rediģēšanas
                            // formā).
                            Forms\Components\TextInput::make('final_price_eur')
                                ->label('Gala cena (€)')
                                ->numeric()
                                ->minValue(0)
                                ->prefix('€')
                                ->placeholder('Ievadi gala cenu')
                                ->visible(fn (Get $get): bool => $get('status') === 'sold')
                                ->required(fn (Get $get): bool => $get('status') === 'sold')
                                ->validationMessages([
                                    'required' => 'Gala cena ir obligāta, atzīmējot īpašumu kā pārdotu.',
                                ]),
                            Forms\Components\TextInput::make('commission_eur')
                                ->label('Komisija kopā (€)')
                                ->numeric()
                                ->minValue(0)
                                ->prefix('€')
                                ->placeholder('Ievadi komisiju')
                                ->visible(fn (Get $get): bool => $get('status') === 'sold')
                                ->required(fn (Get $get): bool => $get('status') === 'sold')
                                ->validationMessages([
                                    'required' => 'Komisijas summa ir obligāta, atzīmējot īpašumu kā pārdotu.',
                                ]),
                            Forms\Components\DatePicker::make('commission_received_at')
                                ->label('Komisijas saņemšanas datums')
                                ->native(false)
                                ->displayFormat('d.m.Y')
                                ->default(fn (CrmProperty $record): string => $record->commission_received_at?->toDateString() ?? now()->toDateString())
                                ->visible(fn (Get $get): bool => $get('status') === 'sold')
                                ->required(fn (Get $get): bool => $get('status') === 'sold')
                                ->helperText('Ja komisija saņemta vēlāk, nomaini datumu.'),
                            Forms\Components\TextInput::make('agent_commission_percent')
                                ->label('Aģenta daļa (%)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->suffix('%')
                                ->placeholder('Automātiski pēc līmeņa')
                                ->default(fn (CrmProperty $record): ?float => $record->agent_commission_percent !== null
                                    ? (float) $record->agent_commission_percent
                                    : ($record->owner ? app(AgentReportingService::class)->effectivePercentFor($record->owner, $record->commission_received_at ?? now()) : null))
                                ->visible(fn (Get $get): bool => $get('status') === 'sold')
                                ->disabled(fn (): bool => ! (auth()->user()?->can('manage') ?? false)),
                        ])
                        ->action(function (CrmProperty $record, array $data, $livewire): void {
                            $status = (string) $data['status'];

                            if ($status === $record->status) {
                                Notification::make()
                                    ->title('Statuss nav mainīts')
                                    ->body('Īpašumam jau ir izvēlētais statuss.')
                                    ->send();

                                return;
                            }

                            // Pārdotu īpašumu nevar reģistrēt bez pārdevēja.
                            if ($status === 'sold' && ! $record->hasSeller()) {
                                Notification::make()
                                    ->title('Nav piesaistīta pārdevēja')
                                    ->body('Īpašumu nevar atzīmēt kā "Pārdots" bez piesaistīta pārdevēja. Vispirms piesaisti pārdevēju.')
                                    ->warning()
                                    ->send();

                                return;
                            }

                            $update = ['status' => $status];
                            if ($status === 'sold') {
                                $update['final_price_eur'] = $data['final_price_eur'];
                                $update['commission_eur'] = $data['commission_eur'];
                                if (filled($data['commission_received_at'] ?? null)) {
                                    $update['commission_received_at'] = $data['commission_received_at'];
                                }
                                if (filled($data['agent_commission_percent'] ?? null)) {
                                    $update['agent_commission_percent'] = $data['agent_commission_percent'];
                                }
                            }

                            $record->update($update);

                            Notification::make()
                                ->title('Statuss mainīts uz "'.(CrmProperty::STATUSES[$status] ?? $status).'"')
                                ->success()
                                ->send();

                            if ($status === 'sold') {
                                if ($record->isNewPriceRecord()) {
                                    $livewire->dispatch(
                                        'pdc-celebration',
                                        type: 'record',
                                        title: 'Jauns rekords! Tavs dārgākais pārdotais objekts',
                                        subtitle: number_format((float) $record->final_price_eur, 0, ',', ' ').' € - '.$record->title,
                                    );
                                } else {
                                    $livewire->dispatch('pdc-property-sold', title: $record->title);
                                }
                            }
                        }),

                    // Ātrā darbība pārdotiem īpašumiem: vienā klikšķī atver
                    // jau esošo "Paldies par sadarbību" e-pastu (Google
                    // atsauksmes saite). Adresāts: pārdevējs, ja tam ir
                    // e-pasts; citādi pirmais piesaistītais klients ar e-pastu.
                    Actions\Action::make('send_thanks')
                        ->label(fn (CrmProperty $record): string => self::thanksAlreadySent($record) ? 'Paldies nosūtīts' : 'Nosūtīt paldies')
                        ->icon(fn (CrmProperty $record): string => self::thanksAlreadySent($record) ? 'heroicon-o-check-circle' : 'heroicon-o-hand-thumb-up')
                        ->color('gray')
                        ->visible(fn (CrmProperty $record): bool => $record->status === 'sold'
                            && ! auth()->user()?->isPhoto()
                            && self::thanksClient($record) !== null)
                        ->action(function (CrmProperty $record, $livewire): void {
                            $client = self::thanksClient($record);

                            if (! $client) {
                                return;
                            }

                            $sent = self::thanksAlreadySent($record);

                            $livewire->dispatch(
                                'pdc-open-client-email',
                                id: $client->id,
                                name: $client->name,
                                email: $client->email,
                                url: route('properties.clients.send-email', [
                                    'propertySlug' => $record->slug ?? $record->getKey(),
                                    'client' => $client->id,
                                ]),
                                resend: $sent,
                                lastEmail: $sent ? EmailLog::lastClientThanks($record->id, $client->id)?->preview() : null,
                            );
                        }),
                    Actions\Action::make('open_site')
                        ->label('Atvērt mājaslapā')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->color('gray')
                        ->visible(fn (CrmProperty $record): bool => $record->isPubliclyListed())
                        ->url(fn (CrmProperty $record): string => $record->public_url)
                        ->openUrlInNewTab(),
                    Actions\ActionGroup::make([
                        Actions\Action::make('pdf_short')
                            ->label('Īsais PDF (1 lpp.)')
                            ->icon('heroicon-o-document')
                            ->color('gray')
                            ->url(fn (CrmProperty $record): string => route('properties.marketing', [
                                'propertySlug' => $record->slug ?? $record->getKey(),
                            ]))
                            ->openUrlInNewTab(),
                        Actions\Action::make('pdf_long')
                            ->label('Garais PDF (4 lpp.)')
                            ->icon('heroicon-o-document-text')
                            ->color('gray')
                            ->url(fn (CrmProperty $record): string => route('properties.marketing.long', [
                                'propertySlug' => $record->slug ?? $record->getKey(),
                            ]))
                            ->openUrlInNewTab(),
                    ])
                        ->label('Ģenerēt PDF')
                        ->icon('heroicon-o-document-arrow-down')
                        ->color('gray'),
                    LawyerDocumentAction::make(),
                    Actions\ViewAction::make()->label('Skatīt')->color('gray'),
                    Actions\EditAction::make()->label('Rediģēt')->color('gray'),
                    // Mīkstā dzēšana (CRM 2.1, #1): statuss "Dzēsts" - dati,
                    // bildes un vēsture paliek; WP sinhronizācija automātiski
                    // noņem īpašumu no mājaslapas (deleted → draft).
                    Actions\Action::make('delete_property')
                        ->label('Dzēst')
                        ->icon('heroicon-s-trash')
                        ->color('danger')
                        ->visible(fn (CrmProperty $record): bool => $record->status !== 'deleted'
                            && ! auth()->user()?->isPhoto())
                        ->requiresConfirmation()
                        ->modalHeading('Vai tiešām dzēst šo īpašumu?')
                        ->modalDescription('Īpašums tiks pārvietots uz "Dzēstie" un noņemts no mājaslapas. Datus varēs atjaunot.')
                        ->modalSubmitActionLabel('Dzēst')
                        ->action(function (CrmProperty $record): void {
                            $record->update(['status' => 'deleted']);
                            Notification::make()
                                ->title('Īpašums dzēsts')
                                ->body('Pārvietots uz "Dzēstie".')
                                ->success()
                                ->send();
                        }),
                    Actions\Action::make('restore_property')
                        ->label('Atjaunot')
                        ->icon('heroicon-o-arrow-path')
                        ->color('gray')
                        ->visible(fn (CrmProperty $record): bool => $record->status === 'deleted')
                        ->requiresConfirmation()
                        ->modalHeading('Atjaunot īpašumu?')
                        ->modalDescription('Īpašums atgriezīsies kā melnraksts un būs redzams aktīvo īpašumu sarakstā.')
                        ->modalSubmitActionLabel('Atjaunot')
                        ->action(function (CrmProperty $record): void {
                            $record->update(['status' => 'draft']);
                            Notification::make()
                                ->title('Īpašums atjaunots')
                                ->success()
                                ->send();
                        }),
                    // Neatgriezeniska dzēšana (CRM 2.2, #1): tikai "Dzēstie"
                    // sadaļā un tikai administratoram. Atšķirībā no "Dzēst"
                    // (statuss → "Dzēsts") šī darbība ierakstu IZŅEM no CRM -
                    // bildes dzēš no diska, pivot un apraksta versijas kaskādē
                    // datubāzē; WP pusē īpašums jau ir atspiests (statuss
                    // "Dzēsts") un pēc dzēšanas pazūd no feeda.
                    Actions\Action::make('force_delete_property')
                        ->label('Izdzēst neatgriezeniski')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->visible(fn (CrmProperty $record): bool => $record->status === 'deleted'
                            && auth()->user()?->can('manage'))
                        ->requiresConfirmation()
                        ->modalHeading('Vai tiešām vēlaties neatgriezeniski dzēst šo īpašumu?')
                        ->modalDescription('Pēc dzēšanas īpašumu vairs nebūs iespējams atjaunot un tas tiks pilnībā izņemts no CRM sistēmas.')
                        ->modalSubmitActionLabel('Izdzēst neatgriezeniski')
                        ->action(function (CrmProperty $record): void {
                            foreach ($record->attachments()->get() as $attachment) {
                                if (str_starts_with($attachment->path, 'http://') || str_starts_with($attachment->path, 'https://')) {
                                    continue;
                                }
                                Storage::disk($attachment->disk)->delete($attachment->path);
                            }
                            $record->attachments()->delete();
                            $record->delete();

                            Notification::make()
                                ->title('Īpašums neatgriezeniski izdzēsts')
                                ->body('Īpašums un visi saistītie dati ir pilnībā izņemti no CRM.')
                                ->success()
                                ->send();
                        }),
                ])->color('gray'),
            ])
            ->bulkActions(auth()->user()?->isPhoto() ? [] : [
                Actions\BulkActionGroup::make([
                    Actions\BulkAction::make('set_status')
                        ->label('Mainīt statusu')
                        ->icon('heroicon-o-arrow-path')
                        ->color('gray')
                        ->form([
                            Forms\Components\Select::make('status')
                                ->label('Statuss')
                                ->options(array_diff_key(CrmProperty::STATUSES, ['deleted' => true]))
                                ->required()
                                ->live(),
                            Forms\Components\TextInput::make('final_price_eur')
                                ->label('Gala cena (€)')
                                ->numeric()
                                ->minValue(0)
                                ->prefix('€')
                                ->visible(fn (Get $get): bool => $get('status') === 'sold')
                                ->required(fn (Get $get): bool => $get('status') === 'sold')
                                ->validationMessages([
                                    'required' => 'Gala cena ir obligāta, atzīmējot īpašumu kā pārdotu.',
                                ]),
                            Forms\Components\TextInput::make('commission_eur')
                                ->label('Komisija kopā (€)')
                                ->numeric()
                                ->minValue(0)
                                ->prefix('€')
                                ->visible(fn (Get $get): bool => $get('status') === 'sold')
                                ->required(fn (Get $get): bool => $get('status') === 'sold')
                                ->validationMessages([
                                    'required' => 'Komisijas summa ir obligāta, atzīmējot īpašumu kā pārdotu.',
                                ]),
                            Forms\Components\DatePicker::make('commission_received_at')
                                ->label('Komisijas saņemšanas datums')
                                ->native(false)
                                ->displayFormat('d.m.Y')
                                ->default(fn (): string => now()->toDateString())
                                ->visible(fn (Get $get): bool => $get('status') === 'sold')
                                ->required(fn (Get $get): bool => $get('status') === 'sold'),
                            Forms\Components\TextInput::make('agent_commission_percent')
                                ->label('Aģenta daļa (%)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->suffix('%')
                                ->placeholder('Automātiski pēc līmeņa')
                                ->visible(fn (Get $get): bool => $get('status') === 'sold')
                                ->disabled(fn (): bool => ! (auth()->user()?->can('manage') ?? false)),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $status = (string) $data['status'];
                            $updated = 0;
                            $blocked = [];

                            foreach ($records as $record) {
                                if ($record->status === $status) {
                                    continue;
                                }

                                // Pārdotu īpašumu nevar atzīmēt bez pārdevēja.
                                if ($status === 'sold' && ! $record->hasSeller()) {
                                    $blocked[] = $record->title;

                                    continue;
                                }

                                $update = ['status' => $status];
                                if ($status === 'sold') {
                                    $update['final_price_eur'] = $data['final_price_eur'];
                                    $update['commission_eur'] = $data['commission_eur'];
                                    if (filled($data['commission_received_at'] ?? null)) {
                                        $update['commission_received_at'] = $data['commission_received_at'];
                                    }
                                    if (filled($data['agent_commission_percent'] ?? null)) {
                                        $update['agent_commission_percent'] = $data['agent_commission_percent'];
                                    }
                                }

                                $record->update($update);
                                $updated++;
                            }

                            if ($updated > 0) {
                                Notification::make()
                                    ->title($updated.' īpašumi atjaunināti')
                                    ->success()
                                    ->send();
                            }

                            if ($blocked !== []) {
                                $names = array_slice($blocked, 0, 5);

                                Notification::make()
                                    ->title('Dažus nevarēja atzīmēt kā "Pārdots"')
                                    ->body('Nav piesaistīta pārdevēja: '.implode(', ', $names).(count($blocked) > 5 ? '…' : ''))
                                    ->warning()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCrmProperties::route('/'),
            'create' => Pages\CreateCrmProperty::route('/create'),
            'view' => Pages\ViewCrmProperty::route('/{record}'),
            'edit' => Pages\EditCrmProperty::route('/{record}/edit'),
        ];
    }

    public static function getRelations(): array
    {
        return [
            ClientsRelationManager::class,
        ];
    }
}
