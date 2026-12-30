<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Services\AgentReports\AgentReportingService;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

class AgentActivityOverview extends Widget
{
    protected string $view = 'filament.admin.widgets.agent-activity-overview';

    protected static ?int $sort = -1;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    public string $period = 'week';

    public string $weekStart = '';

    public string $month = '';

    public int $year = 0;

    public string $metric = 'points';

    public static function canView(): bool
    {
        return auth()->user()?->can('manage') ?? false;
    }

    public function mount(): void
    {
        $service = app(AgentReportingService::class);
        $this->weekStart = $service->currentWeekStart()->toDateString();
        $this->month = now()->format('Y-m');
        $this->year = (int) now()->year;
    }

    public function updatedWeekStart(mixed $value): void
    {
        if (blank($value)) {
            return;
        }

        $this->weekStart = app(AgentReportingService::class)->weekStartFor((string) $value)->toDateString();
    }

    public function weekOptions(): array
    {
        $service = app(AgentReportingService::class);
        $current = $service->currentWeekStart();
        $options = [];
        for ($i = 0; $i < 16; $i++) {
            $week = $current->copy()->subWeeks($i);
            $options[$week->toDateString()] = $week->format('d.m').' - '.$week->copy()->addDays(6)->format('d.m.Y');
        }

        if ($this->weekStart && ! isset($options[$this->weekStart])) {
            $selected = Carbon::parse($this->weekStart);
            $options[$selected->toDateString()] = $selected->format('d.m').' - '.$selected->copy()->addDays(6)->format('d.m.Y');
            krsort($options);
        }

        return $options;
    }

    public function yearOptions(): array
    {
        $current = (int) now()->year;
        $years = [];
        for ($y = $current; $y >= $current - 5; $y--) {
            $years[$y] = (string) $y;
        }

        if (! isset($years[$this->year])) {
            $years[$this->year] = (string) $this->year;
            krsort($years);
        }

        return $years;
    }

    public function metricOptions(): array
    {
        $options = ['points' => 'Punkti'];
        foreach (AgentReportingService::METRICS as $key => $metric) {
            $options[$key] = $metric['short'];
        }

        return $options;
    }

    public function getData(): array
    {
        $service = app(AgentReportingService::class);
        $period = in_array($this->period, ['week', 'month', 'year'], true) ? $this->period : 'week';
        $metric = array_key_exists($this->metric, $this->metricOptions()) ? $this->metric : 'points';

        if ($period === 'month') {
            try {
                $start = Carbon::createFromFormat('Y-m', $this->month)->startOfMonth();
            } catch (\Throwable) {
                $start = now()->startOfMonth();
            }

            $label = $start->locale('lv')->translatedFormat('F Y');
            $data = $service->rangeTeamRows($start, $start->copy()->endOfMonth(), $label);
            $funnel = $service->companyFunnel($start, $start->copy()->endOfMonth());
        } elseif ($period === 'year') {
            $start = Carbon::create(max(2000, $this->year), 1, 1)->startOfYear();
            $label = (string) $start->year;
            $data = $service->rangeTeamRows($start, $start->copy()->endOfYear(), $label);
            $funnel = $service->companyFunnel($start, $start->copy()->endOfYear());
        } else {
            $start = $service->weekStartFor($this->weekStart ?: now());
            $data = $service->weekTeamRows($start);
            $funnel = $service->companyFunnel($start, $start->copy()->addDays(6)->endOfDay());
        }

        $endWeek = $period === 'week' ? $start : $service->currentWeekStart();

        return [
            'period' => $period,
            'data' => $data,
            'funnel' => $funnel,
            'is_week' => $period === 'week',
            'metric' => $metric,
            'company_weekly' => $service->companyWeeklySeries($metric, 12, $endWeek),
        ];
    }
}
