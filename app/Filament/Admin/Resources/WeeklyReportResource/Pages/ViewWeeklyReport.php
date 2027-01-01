<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\WeeklyReportResource\Pages;

use App\Filament\Admin\Resources\WeeklyReportResource;
use App\Models\AgentLeadActivity;
use App\Models\AgentWeeklyReport;
use App\Models\AgentWeeklyReportActivity;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AgentReports\AgentReportingService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewWeeklyReport extends ViewRecord
{
    protected static string $resource = WeeklyReportResource::class;

    protected string $view = 'filament.admin.resources.weekly-report-resource.pages.view-weekly-report';

    public array $metrics = [];

    public array $quantities = [];

    public array $statuses = [];

    public string $comment = '';

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->fillReport();
    }

    public function getTitle(): string
    {
        $record = $this->getRecord();

        return $record instanceof AgentWeeklyReport
            ? 'Aģentu pārskats: '.($record->user?->name ?? '').' - '.$record->weekLabel()
            : 'Aģentu pārskats';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Atpakaļ uz sarakstu')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(WeeklyReportResource::getUrl('index')),
        ];
    }

    public function fillReport(): void
    {
        $record = $this->getRecord();
        if (! $record instanceof AgentWeeklyReport) {
            return;
        }

        $record->load('activities');
        $this->metrics = [];
        foreach (array_keys(AgentReportingService::METRICS) as $key) {
            $this->metrics[$key] = (int) ($record->{$key} ?? 0);
        }

        $entries = $record->activities->keyBy('activity_id');
        $this->quantities = [];
        $this->statuses = [];

        foreach (AgentLeadActivity::query()->active()->orderBy('sort_order')->orderBy('id')->get() as $activity) {
            $entry = $entries->get($activity->id);
            $this->quantities[$activity->id] = (int) ($entry?->quantity ?? 0);
            $this->statuses[$activity->id] = $entry?->status ?? 'accepted';
        }

        $this->comment = (string) ($record->comment ?? '');
    }

    public function saveReport(): void
    {
        $record = $this->getRecord();
        if (! $record instanceof AgentWeeklyReport || ! $record->user) {
            return;
        }

        $metrics = [];
        foreach (array_keys(AgentReportingService::METRICS) as $key) {
            $metrics[$key] = max(0, (int) ($this->metrics[$key] ?? 0));
        }

        $quantities = [];
        $statuses = [];
        foreach (AgentLeadActivity::query()->active()->pluck('id') as $id) {
            $quantities[(int) $id] = max(0, (int) ($this->quantities[$id] ?? 0));
            $statuses[(int) $id] = in_array($this->statuses[$id] ?? 'accepted', ['accepted', 'rejected'], true)
                ? $this->statuses[$id]
                : 'accepted';
        }

        $service = app(AgentReportingService::class);
        $service->saveAdminReport(
            $record->user,
            $record->week_start,
            $metrics,
            $quantities,
            $this->comment,
            false,
            $statuses,
        );

        $this->record->refresh();
        $this->fillReport();

        Notification::make()->title('Pārskats saglabāts')->success()->send();
    }

    /** @return array<int, array<string, mixed>> */
    public function getHistory(): array
    {
        $record = $this->getRecord();
        if (! $record instanceof AgentWeeklyReport) {
            return [];
        }

        $logs = AuditLog::query()
            ->where('entity', 'agent_weekly_report')
            ->where('entity_id', $record->id)
            ->orderByDesc('created_at')
            ->limit(15)
            ->get();

        $userNames = User::query()
            ->whereIn('id', $logs->pluck('actor_user_id')->filter()->unique())
            ->pluck('name', 'id');

        return $logs->map(function (AuditLog $log) use ($userNames): array {
            $after = is_array($log->after) ? $log->after : [];
            $points = $after['points'] ?? null;
            $metrics = $after['metrics'] ?? [];

            return [
                'time' => $log->created_at?->format('d.m.Y H:i'),
                'actor' => $userNames[$log->actor_user_id] ?? 'Sistēma',
                'action' => $log->action,
                'points' => $points,
                'metrics' => $metrics,
            ];
        })->all();
    }

    public function previewPoints(AgentLeadActivity $activity): int
    {
        $quantity = max(0, (int) ($this->quantities[$activity->id] ?? 0));
        $status = $this->statuses[$activity->id] ?? 'accepted';
        if ($status === 'rejected') {
            return 0;
        }

        $record = $this->getRecord();
        $entry = $record instanceof AgentWeeklyReport
            ? $record->activities->firstWhere('activity_id', $activity->id)
            : null;

        $size = max(1, (int) ($entry?->unit_size ?? $activity->unit_size));
        $unitPoints = (int) ($entry?->points_per_unit ?? $activity->points_per_unit);

        return intdiv($quantity, $size) * $unitPoints;
    }

    /** @return array<string, mixed> */
    public function getReportData(): array
    {
        $record = $this->getRecord();
        if (! $record instanceof AgentWeeklyReport) {
            return [];
        }

        $record->load('activities');
        $points = $record->activities->sum(fn (AgentWeeklyReportActivity $a): int => $a->status === 'accepted' ? (int) $a->points : 0);
        $service = app(AgentReportingService::class);

        return [
            'record' => $record,
            'agent' => $record->user,
            'points' => $points,
            'activities' => AgentLeadActivity::query()->active()->orderBy('sort_order')->orderBy('id')->get(),
            'entries' => $record->activities->keyBy('activity_id'),
            'categories' => AgentLeadActivity::CATEGORIES,
            'auto_partnerships' => (int) $record->auto_new_partnerships,
            'auto_deals' => (int) $record->auto_deals,
            'partnerships_edited' => $record->partnershipsEdited(),
            'deals_edited' => $record->dealsEdited(),
            'history' => $this->getHistory(),
        ];
    }
}
