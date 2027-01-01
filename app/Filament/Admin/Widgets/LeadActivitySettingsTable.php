<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Models\AgentLeadActivity;
use Filament\Actions;
use Filament\Forms;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Nedēļas pārskata aktivitāšu saraksts un rediģēšana "Iestatījumi" lapā.
 */
class LeadActivitySettingsTable extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    /** @return array<int, Forms\Components\Component> */
    private static function formSchema(): array
    {
        return [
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
                ->helperText('Piemērs: 10 draugiem = 1 vienība.'),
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
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(AgentLeadActivity::query())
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
            ->headerActions([
                Actions\CreateAction::make()
                    ->label('Pievienot aktivitāti')
                    ->icon('heroicon-o-plus')
                    ->modalHeading('Jauna aktivitāte')
                    ->modalSubmitActionLabel('Pievienot')
                    ->form(self::formSchema()),
            ])
            ->actions([
                Actions\EditAction::make()
                    ->label('Rediģēt')
                    ->modalHeading('Rediģēt aktivitāti')
                    ->modalSubmitActionLabel('Saglabāt')
                    ->form(self::formSchema()),
                Actions\DeleteAction::make()
                    ->label('Dzēst')
                    ->color('danger')
                    ->requiresConfirmation(),
            ])
            ->defaultSort('sort_order')
            ->paginated(false);
    }
}
