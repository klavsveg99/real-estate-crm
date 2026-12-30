<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\WeeklyReportResource\Pages;
use App\Models\AgentWeeklyReport;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class WeeklyReportResource extends Resource
{
    protected static ?string $model = AgentWeeklyReport::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Nedēļas atskaites';

    protected static string|UnitEnum|null $navigationGroup = 'Darbplūsma';

    protected static ?string $modelLabel = 'Nedēļas atskaite';

    protected static ?string $pluralModelLabel = 'Nedēļas atskaites';

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('manage') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user', 'activities']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->extraAttributes(['class' => 'pdc-weekly-reports-table'])
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Aģents')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('week_start')
                    ->label('Nedēļa')
                    ->formatStateUsing(fn ($state, AgentWeeklyReport $record): string => $record->weekLabel())
                    ->sortable(),
                Tables\Columns\TextColumn::make('submitted_at')
                    ->label('Iesniegts')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->placeholder('Nav iesniegts'),
                Tables\Columns\TextColumn::make('new_partnerships')
                    ->label('Jaunas sadarbības')
                    ->alignCenter()
                    ->formatStateUsing(fn ($state, AgentWeeklyReport $record): string => (string) $state.($record->partnershipsEdited() ? ' *' : '')),
                Tables\Columns\TextColumn::make('deals')
                    ->label('Darījumi')
                    ->alignCenter()
                    ->formatStateUsing(fn ($state, AgentWeeklyReport $record): string => (string) $state.($record->dealsEdited() ? ' *' : '')),
                Tables\Columns\TextColumn::make('points')
                    ->label('Punkti')
                    ->state(fn (AgentWeeklyReport $record): int => $record->totalPoints())
                    ->alignCenter()
                    ->badge()
                    ->color('primary'),
                Tables\Columns\TextColumn::make('edited')
                    ->label('Labojumi')
                    ->state(fn (AgentWeeklyReport $record): string => ($record->partnershipsEdited() || $record->dealsEdited()) ? 'Aģents laboja' : '-')
                    ->color(fn ($state): ?string => $state === '-' ? null : 'warning'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('user_id')
                    ->label('Aģents')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('week')
                    ->label('Nedēļa')
                    ->form([
                        DatePicker::make('week_from')->label('No')->native(false)->displayFormat('d.m.Y'),
                        DatePicker::make('week_to')->label('Līdz')->native(false)->displayFormat('d.m.Y'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['week_from'] ?? null, fn (Builder $q, $date) => $q->whereDate('week_start', '>=', $date))
                            ->when($data['week_to'] ?? null, fn (Builder $q, $date) => $q->whereDate('week_start', '<=', $date));
                    }),
            ])
            ->actions([
                Actions\ActionGroup::make([
                    Actions\ViewAction::make()->label('Skatīt')->color('gray'),
                ])->color('gray'),
            ])
            ->defaultSort('week_start', 'desc')
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWeeklyReports::route('/'),
            'view' => Pages\ViewWeeklyReport::route('/{record}'),
        ];
    }
}
