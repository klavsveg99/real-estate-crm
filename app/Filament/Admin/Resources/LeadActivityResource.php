<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\LeadActivityResource\Pages;
use App\Models\AgentLeadActivity;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use UnitEnum;

class LeadActivityResource extends Resource
{
    protected static ?string $model = AgentLeadActivity::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bolt';

    protected static ?string $navigationLabel = 'Līdu aktivitātes';

    protected static string|UnitEnum|null $navigationGroup = 'Sistēma';

    protected static ?string $modelLabel = 'Līdu aktivitāte';

    protected static ?string $pluralModelLabel = 'Līdu aktivitātes';

    protected static ?int $navigationSort = 15;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('manage') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('Aktivitāte')->columns(2)->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nosaukums')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Forms\Components\Select::make('category')
                    ->label('Kategorija')
                    ->options(AgentLeadActivity::CATEGORIES)
                    ->required()
                    ->native(false),
                Forms\Components\TextInput::make('unit_label')
                    ->label('Mērvienība')
                    ->required()
                    ->maxLength(100)
                    ->placeholder('piem., zvani, draugi'),
                Forms\Components\TextInput::make('unit_size')
                    ->label('Vienības lielums')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->default(1)
                    ->required()
                    ->helperText('Piemēram, 10, ja punkti tiek piešķirti par katriem 10 draugiem.'),
                Forms\Components\TextInput::make('points_per_unit')
                    ->label('Punkti par vienību')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(1)
                    ->required(),
                Forms\Components\TextInput::make('sort_order')
                    ->label('Kārtas numurs')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(0),
                Forms\Components\Toggle::make('active')
                    ->label('Aktīva')
                    ->default(true)
                    ->inline(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->extraAttributes(['class' => 'pdc-lead-activities-table'])
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')->label('#')->sortable()->width('60px'),
                Tables\Columns\TextColumn::make('name')->label('Nosaukums')->searchable()->wrap()->weight('bold'),
                Tables\Columns\TextColumn::make('category')
                    ->label('Kategorija')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn ($state): string => AgentLeadActivity::CATEGORIES[$state] ?? (string) $state),
                Tables\Columns\TextColumn::make('unit_label')->label('Mērvienība'),
                Tables\Columns\TextColumn::make('unit_size')->label('Vienības lielums')->alignCenter(),
                Tables\Columns\TextColumn::make('points_per_unit')->label('Punkti')->alignCenter()->badge()->color('primary'),
                Tables\Columns\IconColumn::make('active')->label('Aktīva')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')->label('Kategorija')->options(AgentLeadActivity::CATEGORIES),
                Tables\Filters\TernaryFilter::make('active')->label('Aktīva'),
            ])
            ->actions([
                Actions\EditAction::make()->label('Rediģēt'),
            ])
            ->defaultSort('sort_order')
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLeadActivities::route('/'),
            'create' => Pages\CreateLeadActivity::route('/create'),
            'edit' => Pages\EditLeadActivity::route('/{record}/edit'),
        ];
    }
}
