<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Models\AgentLeadActivity;
use App\Models\AgentWeeklyReport;
use App\Models\User;
use App\Services\AgentReports\AgentReportingService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;

class MyReport extends Page
{
    protected static ?string $slug = 'mans-parskats';

    protected static ?string $navigationLabel = 'Mans pārskats';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static string|\UnitEnum|null $navigationGroup = 'Darbplūsma';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.my-report';

    public string $weekStart = '';

    /** @var array<string, int> */
    public array $metrics = [];

    /** @var array<int, int> */
    public array $quantities = [];

    public string $comment = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAgent() ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function getTitle(): string
    {
        return 'Mans pārskats';
    }

    public function mount(): void
    {
        $week = request()->query('week');
        $service = $this->service();
        $start = filled($week) ? $service->weekStartFor((string) $week) : $service->currentWeekStart();

        $this->loadWeek($start);
    }

    public function updatedWeekStart(mixed $value): void
    {
        if (blank($value)) {
            return;
        }

        $this->loadWeek($this->service()->weekStartFor((string) $value));
    }

    private function loadWeek(Carbon $week): void
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return;
        }

        $service = $this->service();
        $this->weekStart = $week->toDateString();
        $report = $service->reportFor($user, $week);
        $activities = AgentLeadActivity::query()->active()->orderBy('sort_order')->orderBy('id')->get();

        $this->metrics = [];
        foreach (array_keys(AgentReportingService::METRICS) as $key) {
            $this->metrics[$key] = $report?->{$key} ?? 0;
        }

        if (! $report) {
            $this->metrics['new_partnerships'] = $service->autoNewPartnerships($user, $week);
            $this->metrics['deals'] = $service->autoDeals($user, $week);
        }

        $existingEntries = $report?->activities->keyBy('activity_id') ?? collect();
        $this->quantities = [];
        foreach ($activities as $activity) {
            $this->quantities[$activity->id] = (int) ($existingEntries->get($activity->id)?->quantity ?? 0);
        }

        $this->comment = (string) ($report?->comment ?? '');
    }

    public function incrementMetric(string $key): void
    {
        if (array_key_exists($key, $this->metrics)) {
            $this->metrics[$key] = max(0, (int) $this->metrics[$key]) + 1;
        }
    }

    public function decrementMetric(string $key): void
    {
        if (array_key_exists($key, $this->metrics)) {
            $this->metrics[$key] = max(0, (int) $this->metrics[$key] - 1);
        }
    }

    public function incrementActivity(int $id): void
    {
        $this->quantities[$id] = max(0, (int) ($this->quantities[$id] ?? 0)) + 1;
    }

    public function decrementActivity(int $id): void
    {
        $this->quantities[$id] = max(0, (int) ($this->quantities[$id] ?? 0) - 1);
    }

    public function saveReport(): void
    {
        $user = auth()->user();
        if (! $user instanceof User || ! $user->isAgent()) {
            return;
        }

        $service = $this->service();
        $week = $service->weekStartFor($this->weekStart);

        if (! $service->isAgentWeekEditable($week)) {
            Notification::make()
                ->title('Šo nedēļu vairs nevar labot')
                ->body('Atskaiti var aizpildīt no piektdienas līdz svētdienas 23:59. Pēc termiņa to var labot tikai administrators.')
                ->danger()
                ->send();

            return;
        }

        $existing = $service->reportFor($user, $week);
        $previousMetrics = $existing ? $service->metricsFromReport($existing) : array_fill_keys(array_keys(AgentReportingService::METRICS), 0);
        $previousMonthPoints = $service->monthPoints($user, $week->year, $week->month);

        $metrics = [];
        foreach (array_keys(AgentReportingService::METRICS) as $key) {
            $metrics[$key] = max(0, (int) ($this->metrics[$key] ?? 0));
        }

        $quantities = [];
        foreach (AgentLeadActivity::query()->active()->pluck('id') as $id) {
            $quantities[(int) $id] = max(0, (int) ($this->quantities[$id] ?? 0));
        }

        $report = $service->saveAgentReport($user, $week, $metrics, $quantities, $this->comment);
        $afterMonthPoints = $service->monthPoints($user, $week->year, $week->month);

        $this->dispatchCelebrations($service, $week, $report, $previousMetrics, $metrics, $previousMonthPoints, $afterMonthPoints);

        Notification::make()
            ->title('Nedēļas atskaite saglabāta')
            ->success()
            ->send();

        $this->loadWeek($week);
    }

    private function dispatchCelebrations(
        AgentReportingService $service,
        Carbon $week,
        AgentWeeklyReport $report,
        array $previousMetrics,
        array $metrics,
        int $previousMonthPoints,
        int $afterMonthPoints,
    ): void {
        $event = null;

        foreach ([1000 => ['gold', 'Zelta līmenis'], 500 => ['silver', 'Sudraba līmenis']] as $threshold => [$level, $label]) {
            if ($previousMonthPoints < $threshold && $afterMonthPoints >= $threshold) {
                $percent = $level === 'gold' ? '60%' : '55%';
                $event = [
                    'type' => 'tier',
                    'tier' => $level,
                    'title' => 'Sasniegts '.$label,
                    'subtitle' => 'Nākamajā mēnesī tava daļa '.$percent,
                ];
                break;
            }
        }

        $recordEvents = $report->record_events;
        if ($event === null && is_array($recordEvents) && $recordEvents !== []) {
            $first = reset($recordEvents);
            $event = [
                'type' => 'record',
                'title' => 'Jauns personīgais rekords!',
                'subtitle' => ($first['label'] ?? 'Rekords').': '.($first['value'] ?? ''),
            ];
        }

        if ($event === null && (int) ($metrics['deals'] ?? 0) > (int) ($previousMetrics['deals'] ?? 0) && (int) $metrics['deals'] > 0) {
            $event = [
                'type' => 'deal',
                'title' => 'Apsveicam ar darījumu!',
                'subtitle' => 'Noslēgts darījums nedēļā '.$report->weekLabel(),
            ];
        }

        if ($event === null && (int) ($metrics['new_partnerships'] ?? 0) > (int) ($previousMetrics['new_partnerships'] ?? 0) && (int) $metrics['new_partnerships'] > 0) {
            $event = [
                'type' => 'partnership',
                'title' => 'Apsveicam! Jauna sadarbība',
                'subtitle' => 'Jauna sadarbība nedēļā '.$report->weekLabel(),
            ];
        }

        if ($event !== null) {
            $this->dispatch('pdc-celebration', ...$event);
        }
    }

    public function getActivitiesProperty()
    {
        return AgentLeadActivity::query()->active()->orderBy('sort_order')->orderBy('id')->get();
    }

    public function weekOptions(): array
    {
        $service = $this->service();
        $current = $service->currentWeekStart();
        $selected = $service->weekStartFor($this->weekStart ?: now());
        $options = [];

        for ($i = 0; $i < 16; $i++) {
            $week = $current->copy()->subWeeks($i);
            if ($week->gt($selected)) {
                $options[$week->toDateString()] = $week->format('d.m').' - '.$week->copy()->addDays(6)->format('d.m.Y');
            }
        }

        if (! isset($options[$selected->toDateString()])) {
            $options[$selected->toDateString()] = $selected->format('d.m').' - '.$selected->copy()->addDays(6)->format('d.m.Y');
        }

        krsort($options);

        return $options;
    }

    public function service(): AgentReportingService
    {
        return app(AgentReportingService::class);
    }
}
