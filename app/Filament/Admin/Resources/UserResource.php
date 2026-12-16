<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\UserResource\Pages;
use App\Filament\Forms\Components\AvatarEditor;
use App\Filament\Forms\Components\PhoneInput;
use App\Models\User;
use App\Rules\Phone;
use App\Support\PhoneFormat;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Aģenti';

    protected static string|UnitEnum|null $navigationGroup = 'Sistēma';

    protected static ?string $modelLabel = 'Lietotājs';

    protected static ?string $pluralModelLabel = 'Lietotāji';

    protected static ?string $recordRouteKeyName = 'slug';

    protected static ?int $navigationSort = 10;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('manage') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return $record instanceof User && $record->hasUserViewPage();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('Pamatdati')->schema([
                Forms\Components\TextInput::make('name')->label('Vārds')->required()->maxLength(255),
                Forms\Components\TextInput::make('email')->label('E-pasts')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                Forms\Components\Select::make('role')->label('Loma')
                    ->options(User::ROLE_LABELS)
                    ->searchable()
                    ->default('aģents')
                    ->required()
                    ->native(false)
                    ->live()
                    ->columnSpanFull()
                    ->dehydrateStateUsing(fn ($state) => $state === 'agent' ? 'aģents' : $state),
            ])->columns(2),

            Section::make('Pircēju atbilstība')->schema([
                Forms\Components\TextInput::make('buyer_match_tolerance_percent')
                    ->label('Cenas pielaide virs budžeta (%)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->suffix('%')
                    ->default(10)
                    ->required(),
            ]),

            Section::make('Parole')->schema([
                Forms\Components\TextInput::make('password')
                    ->label('Parole')
                    ->hint(fn (string $operation): ?string => $operation === 'edit' ? 'Atstāj tukšu, ja nemainīt' : null)
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn ($state) => filled($state))
                    ->maxLength(255)
                    ->confirmed(),
                Forms\Components\TextInput::make('password_confirmation')
                    ->label('Parole atkārtoti')
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(false)
                    ->maxLength(255),
            ])->columns(2),

            Section::make('Aģenta publiskais profils')
                ->columnSpanFull()
                ->schema([
                    AvatarEditor::make('avatar_path')
                        ->label('Foto')
                        ->columnSpanFull(),
                    PhoneInput::make('phone')->label('Tālrunis')->maxLength(20)->rule(new Phone),
                    Forms\Components\TextInput::make('position')->label('Amats')->maxLength(255)->placeholder('Aģents'),
                    Forms\Components\Textarea::make('description')->label('Apraksts')->rows(4)->maxLength(2000)->helperText('Rādās aģenta lapā un īpašuma kontaktblokā')->columnSpanFull(),
                    Forms\Components\TextInput::make('facebook_url')->label('Facebook URL')->url()->maxLength(500)->columnSpan(1),
                    Forms\Components\TextInput::make('instagram_url')->label('Instagram URL')->url()->maxLength(500)->columnSpan(1),
                    Forms\Components\TextInput::make('linkedin_url')->label('LinkedIn URL')->url()->maxLength(500)->columnSpan(1),
                    Forms\Components\TextInput::make('website_url')->label('Mājaslapa')->url()->maxLength(500)->columnSpan(1),
                    Forms\Components\TextInput::make('office_address')->label('Biroja adrese')->maxLength(500)->placeholder('Rīga, Brīvības iela 1')->columnSpanFull(),
                    Forms\Components\Hidden::make('email_signature'),
                    View::make('filament.forms.components.email-signature-preview')
                        ->columnSpanFull()
                        ->visible(fn (string $operation): bool => $operation === 'edit'),
                ])->columns(2),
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
            ->modalHeading('Pārvietot izvēlētos aģentus uz "Dzēstie"?')
            ->modalDescription('Aģenti paliks sadaļā "Dzēstie" un būs atjaunojami.')
            ->modalSubmitActionLabel('Dzēst')
            ->deselectRecordsAfterCompletion();
        $trashSelected->visible(fn (): bool => ($trashSelected->getLivewire()?->activeTab ?? 'active') !== 'deleted');

        $forceDeleteSelected = Actions\ForceDeleteBulkAction::make('force_delete_selected')
            ->label('Izdzēst neatgriezeniski')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Vai tiešām neatgriezeniski dzēst izvēlētos aģentus?')
            ->modalDescription('Ieraksti tiks pilnībā izņemti no CRM, un tos vairs nevarēs atjaunot.')
            ->modalSubmitActionLabel('Izdzēst neatgriezeniski')
            ->deselectRecordsAfterCompletion();
        $forceDeleteSelected->visible(fn (): bool => ($forceDeleteSelected->getLivewire()?->activeTab ?? 'active') === 'deleted'
            && (auth()->user()?->can('manage') ?? false));

        return $table
            ->extraAttributes(['class' => 'pdc-users-table'])
            ->columns([
                Tables\Columns\ImageColumn::make('avatar_path')->label('Foto')->disk('public')->circular()->defaultImageUrl(asset('images/no-photo.svg')),
                Tables\Columns\TextColumn::make('name')->label('Vārds')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->label('E-pasts')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('phone')->label('Tālrunis')->searchable()->sortable()->toggleable()->formatStateUsing(fn ($state) => PhoneFormat::display((string) $state)),
                Tables\Columns\TextColumn::make('office_address')->label('Birojs')->searchable()->toggleable(isToggledHiddenByDefault: true)->placeholder('-'),
                Tables\Columns\TextColumn::make('role')->label('Loma')->badge()->sortable()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'aģents', 'agent' => 'Aģents',
                        'student' => 'Students',
                        'photo' => 'Fotogrāfs',
                        'admin' => 'Administrators',
                        default => $state ?: '-',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->label('Lietotāja tips')
                    ->options(User::ROLE_LABELS)
                    ->query(function (Builder $query, array $data): Builder {
                        $role = $data['value'] ?? null;

                        if ($role === 'aģents') {
                            return $query->whereIn('role', ['aģents', 'agent']);
                        }

                        return $query->when(filled($role), fn (Builder $query): Builder => $query->where('role', $role));
                    }),
            ])
            ->actions([
                Actions\ActionGroup::make([
                    Actions\ViewAction::make()->label('Skatīt')->color('gray')
                        ->visible(fn (User $record): bool => $record->hasUserViewPage() && ! $record->trashed()),
                    Actions\EditAction::make()->label('Rediģēt')->color('gray')
                        ->visible(fn (User $record): bool => ! $record->trashed()),
                    Actions\DeleteAction::make()->label('Dzēst')->color('danger')
                        ->visible(fn (User $record): bool => ! $record->trashed() && $record->id !== auth()->id())
                        ->modalHeading('Pārvietot aģentu uz "Dzēstie"?')
                        ->modalDescription('Aģents pazudīs no aktīvā saraksta, bet paliks sadaļā "Dzēstie" un būs atjaunojams.')
                        ->modalSubmitActionLabel('Dzēst'),
                    Actions\RestoreAction::make()->label('Atjaunot')->color('gray')
                        ->visible(fn (User $record): bool => $record->trashed())
                        ->modalHeading('Atjaunot aģentu?')
                        ->modalDescription('Aģents atgriezīsies aktīvajā sarakstā.')
                        ->modalSubmitActionLabel('Atjaunot'),
                    Actions\ForceDeleteAction::make()->label('Izdzēst neatgriezeniski')->color('danger')
                        ->visible(fn (User $record): bool => $record->trashed() && $record->id !== auth()->id() && (auth()->user()?->can('manage') ?? false))
                        ->modalHeading('Vai tiešām neatgriezeniski dzēst šo aģentu?')
                        ->modalDescription('Aģents tiks pilnībā izņemts no CRM. To vairs nevarēs atjaunot, un viņa īpašumiem tiks noņemts atbildīgais.')
                        ->modalSubmitActionLabel('Izdzēst neatgriezeniski'),
                ])->color('gray'),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    $trashSelected,
                    $forceDeleteSelected,
                ]),
            ])
            ->recordUrl(fn (User $record): ?string => $record->trashed() || ! $record->hasUserViewPage()
                ? null
                : static::getUrl('view', ['record' => $record]))
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
