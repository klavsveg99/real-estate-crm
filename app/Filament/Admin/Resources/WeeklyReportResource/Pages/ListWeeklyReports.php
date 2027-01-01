<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\WeeklyReportResource\Pages;

use App\Filament\Admin\Resources\WeeklyReportResource;
use App\Services\AgentReports\AgentReportingService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListWeeklyReports extends ListRecords
{
    protected static string $resource = WeeklyReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create_report')
                ->label('Pievienot atskaiti')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->form([
                    Select::make('user_id')
                        ->label('Aģents')
                        ->options(fn (): array => app(AgentReportingService::class)->activeAgents()->pluck('name', 'id')->all())
                        ->searchable()
                        ->required(),
                    Select::make('week')
                        ->label('Nedēļa')
                        ->options(fn (): array => $this->weekOptions())
                        ->default(fn (): string => app(AgentReportingService::class)->currentWeekStart()->toDateString())
                        ->native(false)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $service = app(AgentReportingService::class);
                    $user = $service->activeAgents()->firstWhere('id', (int) $data['user_id']);
                    if (! $user) {
                        Notification::make()->title('Aģents nav atrasts')->danger()->send();

                        return;
                    }

                    $weekStart = $service->weekStartFor((string) $data['week']);
                    $autoPartnerships = $service->autoNewPartnerships($user, $weekStart);
                    $autoDeals = $service->autoDeals($user, $weekStart);
                    $metrics = array_fill_keys(array_keys(AgentReportingService::METRICS), 0);
                    $metrics['new_partnerships'] = $autoPartnerships;
                    $metrics['deals'] = $autoDeals;

                    $report = $service->saveAdminReport($user, $weekStart, $metrics, [], null);

                    Notification::make()->title('Atskaite izveidota')->success()->send();
                    $this->redirect(WeeklyReportResource::getUrl('view', ['record' => $report]));
                }),
        ];
    }

    /** @return array<string, string> */
    private function weekOptions(): array
    {
        $current = app(AgentReportingService::class)->currentWeekStart();
        $options = [];

        for ($i = 0; $i < 16; $i++) {
            $week = $current->copy()->subWeeks($i);
            $options[$week->toDateString()] = $week->format('d.m').' - '.$week->copy()->addDays(6)->format('d.m.Y');
        }

        return $options;
    }

    public function getTitle(): string
    {
        return 'Nedēļas atskaites';
    }
}
