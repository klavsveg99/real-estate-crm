<?php

declare(strict_types=1);

namespace App\Services\AgentReports;

use App\Models\AgentLeadActivity;
use App\Models\AgentWeeklyReport;
use App\Models\AgentWeeklyReportActivity;
use App\Models\AgentWeeklyTarget;
use App\Models\Client;
use App\Models\CrmProperty;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Single source of truth for agent weekly reports, points, tiers, records
 * and company/agent stats. All pages and widgets read from this service so
 * the numbers cannot drift apart.
 */
class AgentReportingService
{
    public const METRICS = [
        'new_partnerships' => [
            'label' => 'Jaunas noslēgtās sadarbības',
            'short' => 'Jaunas sadarbības',
            'category' => 'clients',
        ],
        'presented_properties' => [
            'label' => 'Prezentētie objekti no sava portfeļa',
            'short' => 'Prezentētie objekti',
            'category' => 'sales',
        ],
        'presentations' => [
            'label' => 'Prezentācijas kopā',
            'short' => 'Prezentācijas',
            'category' => 'sales',
        ],
        'contacted_prospects' => [
            'label' => 'Jauni uzrunāti potenciālie klienti',
            'short' => 'Uzrunātie klienti',
            'category' => 'clients',
        ],
        'deals' => [
            'label' => 'Noslēgtie darījumi',
            'short' => 'Darījumi',
            'category' => 'sales',
        ],
    ];

    public const FUNNEL_ORDER = [
        'contacted_prospects',
        'presentations',
        'new_partnerships',
        'deals',
    ];

    public const TIERS = [
        ['key' => 'base', 'label' => 'Pamata', 'min' => 0, 'percent' => 50.0],
        ['key' => 'silver', 'label' => 'Sudrabs', 'min' => 500, 'percent' => 55.0],
        ['key' => 'gold', 'label' => 'Zelts', 'min' => 1000, 'percent' => 60.0],
    ];

    public const WEEKLY_PACE = 125;

    /** Start of the report week (Monday) for a date. */
    public function weekStartFor(Carbon|string $date): Carbon
    {
        return Carbon::parse($date)->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    public function currentWeekStart(): Carbon
    {
        return $this->weekStartFor(now());
    }

    public function previousWeekStart(?Carbon $weekStart = null): Carbon
    {
        return ($weekStart ?? $this->currentWeekStart())->copy()->subWeek();
    }

    /** The agent can fill the current week from Friday through Sunday. */
    public function isAgentWeekEditable(Carbon $weekStart): bool
    {
        $current = $this->currentWeekStart();

        if (! $weekStart->isSameDay($current)) {
            return false;
        }

        $open = $current->copy()->addDays(4)->startOfDay();
        $close = $current->copy()->addDays(6)->endOfDay();

        return now()->gte($open) && now()->lte($close);
    }

    public function autoNewPartnerships(User $agent, Carbon $weekStart): int
    {
        $start = $weekStart->copy()->startOfDay();
        $end = $weekStart->copy()->addDays(6)->endOfDay();

        return Client::query()
            ->whereBetween('created_at', [$start, $end])
            ->where(function ($query) use ($agent): void {
                $query->where('created_by_user_id', $agent->id)
                    ->orWhere(function ($fallback) use ($agent): void {
                        $fallback->whereNull('created_by_user_id')
                            ->where('owner_user_id', $agent->id);
                    });
            })
            ->count();
    }

    public function autoDeals(User $agent, Carbon $weekStart): int
    {
        return CrmProperty::query()
            ->where('owner_user_id', $agent->id)
            ->where('status', 'sold')
            ->whereBetween('sold_at', [$weekStart->copy()->startOfDay(), $weekStart->copy()->addDays(6)->endOfDay()])
            ->count();
    }

    public function reportFor(User $agent, Carbon $weekStart): ?AgentWeeklyReport
    {
        return AgentWeeklyReport::query()
            ->where('user_id', $agent->id)
            ->whereDate('week_start', $weekStart->toDateString())
            ->with('activities')
            ->first();
    }

    /**
     * Save the agent's own report. Returns the saved report.
     *
     * @param  array<string, int|string|null>  $metrics
     * @param  array<int, int|string|null>  $quantities  keyed by activity id
     */
    public function saveAgentReport(User $agent, Carbon $weekStart, array $metrics, array $quantities, ?string $comment): AgentWeeklyReport
    {
        $autoPartnerships = $this->autoNewPartnerships($agent, $weekStart);
        $autoDeals = $this->autoDeals($agent, $weekStart);

        return $this->persistReport($agent, $weekStart, $metrics, $quantities, $comment, $autoPartnerships, $autoDeals);
    }

    /**
     * Admin edit (or creation of a missing report). Existing activity rows
     * keep their snapshot point values; only quantity/status changes.
     *
     * @param  array<string, int|string|null>  $metrics
     * @param  array<int, int|string|null>  $quantities  keyed by activity id
     */
    public function saveAdminReport(
        User $agent,
        Carbon $weekStart,
        array $metrics,
        array $quantities,
        ?string $comment,
        bool $updateActivitySnapshots = false,
        array $statuses = [],
    ): AgentWeeklyReport {
        return $this->persistReport(
            $agent,
            $weekStart,
            $metrics,
            $quantities,
            $comment,
            $this->autoNewPartnerships($agent, $weekStart),
            $this->autoDeals($agent, $weekStart),
            updateActivitySnapshots: $updateActivitySnapshots,
            adminContext: true,
            statuses: $statuses,
        );
    }

    private function persistReport(
        User $agent,
        Carbon $weekStart,
        array $metrics,
        array $quantities,
        ?string $comment,
        int $autoPartnerships,
        int $autoDeals,
        bool $updateActivitySnapshots = true,
        bool $adminContext = false,
        array $statuses = [],
    ): AgentWeeklyReport {
        $weekStart = $this->weekStartFor($weekStart);
        $weekEnd = $weekStart->copy()->addDays(6);
        $report = $this->reportFor($agent, $weekStart);
        $before = $report ? $this->snapshot($report) : null;
        $isNew = $report === null;

        if ($report === null) {
            $report = new AgentWeeklyReport([
                'user_id' => $agent->id,
                'week_start' => $weekStart->toDateString(),
                'week_end' => $weekEnd->toDateString(),
            ]);
        }

        $report->fill([
            'presented_properties' => max(0, (int) ($metrics['presented_properties'] ?? 0)),
            'presentations' => max(0, (int) ($metrics['presentations'] ?? 0)),
            'contacted_prospects' => max(0, (int) ($metrics['contacted_prospects'] ?? 0)),
            'new_partnerships' => max(0, (int) ($metrics['new_partnerships'] ?? $autoPartnerships)),
            'deals' => max(0, (int) ($metrics['deals'] ?? $autoDeals)),
            'auto_new_partnerships' => $autoPartnerships,
            'auto_deals' => $autoDeals,
            'comment' => filled($comment) ? trim((string) $comment) : null,
        ]);

        if ($report->submitted_at === null) {
            $report->submitted_at = now();
        }

        $report->save();

        $activities = AgentLeadActivity::query()->active()->orderBy('sort_order')->orderBy('id')->get();

        foreach ($activities as $activity) {
            $existing = $report->activities()->where('activity_id', $activity->id)->first();
            $quantity = max(0, (int) ($quantities[$activity->id] ?? 0));
            $entry = $existing ?? new AgentWeeklyReportActivity([
                'report_id' => $report->id,
                'activity_id' => $activity->id,
            ]);

            $wasChanged = ! $existing
                ? false
                : ((int) $existing->quantity !== $quantity);

            if (! $existing || $updateActivitySnapshots || $existing->name === '') {
                $entry->fill([
                    'name' => $activity->name,
                    'category' => $activity->category,
                    'unit_label' => $activity->unit_label,
                    'unit_size' => max(1, (int) $activity->unit_size),
                    'points_per_unit' => max(0, (int) $activity->points_per_unit),
                ]);
            }

            $entry->quantity = $quantity;

            if ($adminContext && $existing && $wasChanged) {
                $entry->admin_edited = true;
            }

            $status = $existing?->status ?? 'accepted';
            if ($adminContext && isset($statuses[$activity->id]) && in_array($statuses[$activity->id], ['accepted', 'rejected'], true)) {
                $status = (string) $statuses[$activity->id];
                if ($existing && $existing->status !== $status) {
                    $entry->admin_edited = true;
                }
            }

            $entry->status = $status;
            $entry->rejected_at = $status === 'rejected' ? ($existing?->rejected_at ?? now()) : null;
            $entry->rejected_by_user_id = $status === 'rejected' ? ($existing?->rejected_by_user_id ?? auth()->id()) : null;
            $entry->recalculatePoints();
            $entry->save();
        }

        $report->load('activities');

        $newRecordEvents = $this->newRecordEventsForReport($report);
        $report->record_events = $newRecordEvents === [] ? null : $newRecordEvents;
        $report->saveQuietly();

        app(AuditLogger::class)->log(
            $isNew ? 'create' : 'update',
            'agent_weekly_report',
            $report->id,
            $before,
            $this->snapshot($report->fresh('activities')),
        );

        return $report->fresh('activities');
    }

    /** Admin sets the final quantity/status for an activity row. */
    public function updateActivityRow(AgentWeeklyReportActivity $entry, int $quantity, string $status, User $admin): AgentWeeklyReportActivity
    {
        $before = $entry->toArray();
        $status = in_array($status, ['accepted', 'rejected'], true) ? $status : 'accepted';

        if ((int) $entry->quantity !== $quantity || $entry->status !== $status) {
            $entry->quantity = max(0, $quantity);
            $entry->status = $status;
            $entry->admin_edited = true;
            $entry->rejected_at = $status === 'rejected' ? now() : null;
            $entry->rejected_by_user_id = $status === 'rejected' ? $admin->id : null;
            $entry->recalculatePoints();
            $entry->save();

            app(AuditLogger::class)->log('update', 'agent_weekly_report_activity', $entry->id, $before, $entry->toArray());
        }

        return $entry;
    }

    /** @return array<string, mixed> */
    public function snapshot(AgentWeeklyReport $report): array
    {
        $report->loadMissing('activities');

        return [
            'user_id' => $report->user_id,
            'week_start' => $report->week_start?->toDateString(),
            'submitted_at' => $report->submitted_at?->toDateTimeString(),
            'metrics' => $this->metricsFromReport($report),
            'auto' => [
                'new_partnerships' => (int) $report->auto_new_partnerships,
                'deals' => (int) $report->auto_deals,
            ],
            'comment' => $report->comment,
            'points' => $report->totalPoints(),
            'activities' => $report->activities->map(fn (AgentWeeklyReportActivity $a): array => [
                'id' => $a->id,
                'name' => $a->name,
                'category' => $a->category,
                'quantity' => (int) $a->quantity,
                'points' => (int) $a->points,
                'status' => $a->status,
            ])->all(),
        ];
    }

    /** @return array<string, int> */
    public function targetsFor(User $agent): array
    {
        $saved = AgentWeeklyTarget::query()
            ->where('user_id', $agent->id)
            ->pluck('target_value', 'metric')
            ->all();

        $targets = [];
        foreach (array_keys(self::METRICS) as $key) {
            $targets[$key] = (int) ($saved[$key] ?? 0);
        }

        return $targets;
    }

    /** @param array<string, int|string|null> $values */
    public function saveTargets(User $agent, array $values): void
    {
        $before = $this->targetsFor($agent);

        foreach (array_keys(self::METRICS) as $key) {
            $value = max(0, (int) ($values[$key] ?? 0));

            if ($value > 0) {
                AgentWeeklyTarget::query()->updateOrCreate(
                    ['user_id' => $agent->id, 'metric' => $key],
                    ['target_value' => $value],
                );
            } else {
                AgentWeeklyTarget::query()
                    ->where('user_id', $agent->id)
                    ->where('metric', $key)
                    ->delete();
            }
        }

        app(AuditLogger::class)->log('update', 'agent_weekly_targets', $agent->id, $before, $this->targetsFor($agent));
    }

    /**
     * Progress for the current/selected week against the agent's targets.
     *
     * @return array<int, array<string, mixed>>
     */
    public function weekTargetProgress(User $agent, ?AgentWeeklyReport $report = null): array
    {
        $targets = $this->targetsFor($agent);
        $submitted = $report?->isSubmitted() ?? false;
        $rows = [];

        foreach (self::METRICS as $key => $metric) {
            $target = (int) ($targets[$key] ?? 0);
            if ($target <= 0) {
                continue;
            }

            $actual = $submitted ? (int) $report->{$key} : 0;
            $rows[] = [
                'key' => $key,
                'label' => $metric['short'],
                'actual' => $actual,
                'target' => $target,
                'percent' => min(100, (int) round($actual / max(1, $target) * 100)),
                'done' => $actual >= $target,
            ];
        }

        return $rows;
    }

    /**
     * Estimated euro benefit of the next tier from the agent's active,
     * priced property portfolio. The commission rate is estimated from the
     * agent's own sold deals, falling back to the agency average.
     *
     * @return array<string, mixed>
     */
    public function portfolioBenefit(User $agent, float $nextPercent, float $currentPercent): array
    {
        $deltaPercent = max(0.0, $nextPercent - $currentPercent);
        $activeProperties = CrmProperty::query()
            ->where('owner_user_id', $agent->id)
            ->whereIn('status', ['published', 'reserved'])
            ->where('price_eur', '>', 0)
            ->get(['price_eur']);

        $portfolioValue = round((float) $activeProperties->sum('price_eur'), 2);
        $activeCount = $activeProperties->count();
        $ratePercent = $this->estimatedCommissionRate($agent);
        $estimatedCommission = round($portfolioValue * $ratePercent / 100, 2);
        $extraEur = round($estimatedCommission * $deltaPercent / 100, 2);

        return [
            'active_count' => $activeCount,
            'portfolio_value' => $portfolioValue,
            'rate_percent' => $ratePercent,
            'estimated_commission' => $estimatedCommission,
            'delta_percent' => $deltaPercent,
            'extra_eur' => $extraEur,
            'has_data' => $activeCount > 0 && $ratePercent > 0 && $portfolioValue > 0,
        ];
    }

    private function estimatedCommissionRate(User $agent): float
    {
        $agentSold = CrmProperty::query()
            ->where('owner_user_id', $agent->id)
            ->where('status', 'sold')
            ->whereNotNull('final_price_eur')
            ->where('final_price_eur', '>', 0)
            ->whereNotNull('commission_eur')
            ->get(['final_price_eur', 'commission_eur']);

        if ($agentSold->isNotEmpty() && (float) $agentSold->sum('final_price_eur') > 0) {
            return round((float) $agentSold->sum('commission_eur') / (float) $agentSold->sum('final_price_eur') * 100, 2);
        }

        $agencySold = CrmProperty::query()
            ->where('status', 'sold')
            ->whereNotNull('final_price_eur')
            ->where('final_price_eur', '>', 0)
            ->whereNotNull('commission_eur')
            ->get(['final_price_eur', 'commission_eur']);

        if ($agencySold->isNotEmpty() && (float) $agencySold->sum('final_price_eur') > 0) {
            return round((float) $agencySold->sum('commission_eur') / (float) $agencySold->sum('final_price_eur') * 100, 2);
        }

        return 0.0;
    }

    /**
     * Agency-wide weekly series across all submitted reports (admin chart).
     *
     * @return array{labels: array<int,string>, values: array<int,int>}
     */
    public function companyWeeklySeries(string $metric, int $weeks = 12, ?Carbon $endWeekStart = null): array
    {
        $end = ($endWeekStart ?? $this->currentWeekStart())->copy();
        $start = $end->copy()->subWeeks($weeks - 1);

        $reports = AgentWeeklyReport::query()
            ->whereNotNull('submitted_at')
            ->betweenWeeks($start, $end)
            ->with('activities')
            ->get()
            ->groupBy(fn (AgentWeeklyReport $report): string => $report->week_start->toDateString());

        $labels = [];
        $values = [];

        for ($i = $weeks - 1; $i >= 0; $i--) {
            $week = $end->copy()->subWeeks($i);
            $group = $reports->get($week->toDateString(), collect());
            $labels[] = $week->format('d.m');
            $values[] = $metric === 'points'
                ? (int) $group->sum(fn (AgentWeeklyReport $report): int => $this->reportPoints($report))
                : (int) $group->sum(fn (AgentWeeklyReport $report): int => (int) $report->{$metric});
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * Agent's own recent weekly results, including empty/missed weeks.
     *
     * @return array<int, array<string, mixed>>
     */
    public function recentWeeks(User $agent, int $weeks = 12): array
    {
        $current = $this->currentWeekStart();
        $start = $current->copy()->subWeeks($weeks - 1);
        $reports = AgentWeeklyReport::query()
            ->where('user_id', $agent->id)
            ->whereNotNull('submitted_at')
            ->betweenWeeks($start, $current)
            ->with('activities')
            ->get()
            ->keyBy(fn (AgentWeeklyReport $report): string => $report->week_start->toDateString());

        $rows = [];
        for ($i = $weeks - 1; $i >= 0; $i--) {
            $week = $current->copy()->subWeeks($i);
            $report = $reports->get($week->toDateString());
            $values = [];
            foreach (array_keys(self::METRICS) as $key) {
                $values[$key] = $report ? (int) $report->{$key} : 0;
            }

            $rows[] = [
                'week_start' => $week->toDateString(),
                'label' => $week->format('d.m').' - '.$week->copy()->addDays(6)->format('d.m.Y'),
                'is_current' => $week->isSameDay($current),
                'status' => $report ? 'submitted' : ($week->isSameDay($current) ? 'current' : 'missing'),
                'points' => $report ? $this->reportPoints($report) : 0,
                'metrics' => $values,
            ];
        }

        return $rows;
    }

    /** @return array<string, int> */
    public function metricsFromReport(AgentWeeklyReport $report): array
    {
        $out = [];
        foreach (array_keys(self::METRICS) as $key) {
            $out[$key] = (int) ($report->{$key} ?? 0);
        }

        return $out;
    }

    public function reportPoints(AgentWeeklyReport $report): int
    {
        if ($report->submitted_at === null) {
            return 0;
        }

        if ($report->relationLoaded('activities')) {
            return $report->totalPoints();
        }

        return (int) $report->activities()->where('status', 'accepted')->sum('points');
    }

    public function weekPoints(User $agent, Carbon $weekStart): int
    {
        $report = $this->reportFor($agent, $weekStart);

        return $report ? $this->reportPoints($report) : 0;
    }

    public function monthPoints(User $agent, int $year, int $month, ?int $excludeReportId = null): int
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return (int) AgentWeeklyReportActivity::query()
            ->where('status', 'accepted')
            ->whereHas('report', function ($query) use ($agent, $start, $end, $excludeReportId): void {
                $query->where('user_id', $agent->id)
                    ->whereNotNull('submitted_at')
                    ->betweenWeeks($start, $end);

                if ($excludeReportId) {
                    $query->whereKeyNot($excludeReportId);
                }
            })
            ->sum('points');
    }

    /**
     * Rough monthly category result: lead-activity points and metric totals
     * grouped into Klienti / Pārdošana / Mārketings.
     *
     * @return array<string, array<string, mixed>>
     */
    public function monthCategoryBreakdown(User $agent, int $year, int $month): array
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $result = [];

        foreach (AgentLeadActivity::CATEGORIES as $key => $label) {
            $metrics = [];
            foreach (self::METRICS as $metricKey => $metricDef) {
                if (($metricDef['category'] ?? null) === $key) {
                    $metrics[$metricKey] = ['label' => $metricDef['short'], 'value' => 0];
                }
            }

            $result[$key] = [
                'label' => $label,
                'points' => 0,
                'metrics' => $metrics,
            ];
        }

        $reports = AgentWeeklyReport::query()
            ->where('user_id', $agent->id)
            ->whereNotNull('submitted_at')
            ->betweenWeeks($start, $end)
            ->with('activities')
            ->get();

        foreach ($reports as $report) {
            foreach ($report->activities as $activity) {
                if ($activity->status !== 'accepted') {
                    continue;
                }

                $cat = $activity->category;
                if (! isset($result[$cat])) {
                    continue;
                }

                $result[$cat]['points'] += (int) $activity->points;
            }

            foreach (self::METRICS as $metricKey => $metricDef) {
                $cat = $metricDef['category'] ?? 'clients';
                if (! isset($result[$cat]['metrics'][$metricKey])) {
                    continue;
                }

                $result[$cat]['metrics'][$metricKey]['value'] += (int) ($report->{$metricKey} ?? 0);
            }
        }

        return $result;
    }

    /** @return array<string, mixed> */
    public function tierForPoints(int $points): array
    {
        $points = max(0, $points);
        $current = self::TIERS[0];

        foreach (self::TIERS as $tier) {
            if ($points >= $tier['min']) {
                $current = $tier;
            }
        }

        $next = null;
        foreach (self::TIERS as $tier) {
            if ($tier['min'] > $points) {
                $next = $tier;
                break;
            }
        }

        $progress = null;
        if ($next !== null) {
            $span = max(1, $next['min'] - $current['min']);
            $progress = min(100, max(0, (int) round(($points - $current['min']) / $span * 100)));
        }

        return [
            'key' => $current['key'],
            'label' => $current['label'],
            'min' => $current['min'],
            'percent' => (float) $current['percent'],
            'next' => $next ? [
                'key' => $next['key'],
                'label' => $next['label'],
                'min' => $next['min'],
                'percent' => (float) $next['percent'],
                'remaining' => max(0, $next['min'] - $points),
            ] : null,
            'progress' => $next === null ? 100 : $progress,
        ];
    }

    /**
     * Tier earned by the points of a month: those points apply to commissions
     * received in the following month. Therefore the effective tier for a
     * commission received in month M is calculated from month M-1 points.
     *
     * @return array<string, mixed>
     */
    public function tierForMonth(User $agent, Carbon $month): array
    {
        $month = $month->copy()->startOfMonth();
        $previous = $month->copy()->subMonthNoOverflow();
        $points = $this->monthPoints($agent, $previous->year, $previous->month);

        return array_merge($this->tierForPoints($points), [
            'points' => $points,
            'source_month' => $previous->format('Y-m'),
            'target_month' => $month->format('Y-m'),
        ]);
    }

    public function effectivePercentFor(User $agent, Carbon|string|null $commissionReceivedAt = null): float
    {
        $date = $commissionReceivedAt ? Carbon::parse($commissionReceivedAt) : now();

        return (float) ($this->tierForMonth($agent, $date)['percent'] ?? 50.0);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function funnel(User $agent, Carbon $start, Carbon $end): array
    {
        $totals = array_fill_keys(self::FUNNEL_ORDER, 0);

        $reports = AgentWeeklyReport::query()
            ->where('user_id', $agent->id)
            ->whereNotNull('submitted_at')
            ->betweenWeeks($start, $end)
            ->get();

        foreach ($reports as $report) {
            foreach (self::FUNNEL_ORDER as $key) {
                $totals[$key] += (int) $report->{$key};
            }
        }

        return $this->formatFunnel($totals);
    }

    /** @return array<int, array<string, mixed>> */
    public function companyFunnel(Carbon $start, Carbon $end): array
    {
        $totals = array_fill_keys(self::FUNNEL_ORDER, 0);

        $reports = AgentWeeklyReport::query()
            ->whereNotNull('submitted_at')
            ->betweenWeeks($start, $end)
            ->get();

        foreach ($reports as $report) {
            foreach (self::FUNNEL_ORDER as $key) {
                $totals[$key] += (int) $report->{$key};
            }
        }

        return $this->formatFunnel($totals);
    }

    /** @param array<string,int> $totals @return array<int,array<string,mixed>> */
    private function formatFunnel(array $totals): array
    {
        $steps = [];
        $previous = null;

        foreach (self::FUNNEL_ORDER as $key) {
            $value = (int) ($totals[$key] ?? 0);
            $conversion = $previous !== null && $previous > 0
                ? round($value / $previous * 100, 1)
                : null;

            $steps[] = [
                'key' => $key,
                'label' => self::METRICS[$key]['short'],
                'value' => $value,
                'conversion' => $conversion,
            ];

            $previous = $value;
        }

        return $steps;
    }

    /**
     * @return array{labels: array<int,string>, values: array<int,int>}
     */
    public function weeklySeries(User $agent, string $metric, int $weeks = 12, ?Carbon $endWeekStart = null): array
    {
        $end = ($endWeekStart ?? $this->currentWeekStart())->copy();
        $reports = AgentWeeklyReport::query()
            ->where('user_id', $agent->id)
            ->whereNotNull('submitted_at')
            ->betweenWeeks($end->copy()->subWeeks($weeks - 1), $end)
            ->with('activities')
            ->get()
            ->keyBy(fn (AgentWeeklyReport $r): string => $r->week_start->toDateString());

        $labels = [];
        $values = [];

        for ($i = $weeks - 1; $i >= 0; $i--) {
            $week = $end->copy()->subWeeks($i);
            $report = $reports->get($week->toDateString());
            $labels[] = $week->format('d.m');
            $values[] = $metric === 'points'
                ? ($report ? $this->reportPoints($report) : 0)
                : (int) ($report?->{$metric} ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function monthlyTotals(User $agent, int $year): array
    {
        $reports = AgentWeeklyReport::query()
            ->where('user_id', $agent->id)
            ->whereNotNull('submitted_at')
            ->whereYear('week_start', $year)
            ->with('activities')
            ->get();

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = array_merge(
                ['month' => $m, 'label' => ucfirst(Carbon::create($year, $m, 1)->locale('lv')->translatedFormat('F')), 'points' => 0],
                array_fill_keys(array_keys(self::METRICS), 0),
            );
        }

        foreach ($reports as $report) {
            $m = (int) $report->week_start->format('n');
            $months[$m]['points'] += $this->reportPoints($report);
            foreach (array_keys(self::METRICS) as $key) {
                $months[$m][$key] += (int) $report->{$key};
            }
        }

        return array_values($months);
    }

    /**
     * Personal records. When $excluding is passed, that report is removed
     * from history (used to detect which records a report has just set).
     *
     * @return array<string, mixed>
     */
    public function records(User $agent, ?AgentWeeklyReport $excluding = null): array
    {
        $reports = AgentWeeklyReport::query()
            ->where('user_id', $agent->id)
            ->whereNotNull('submitted_at')
            ->when($excluding?->exists, fn ($q) => $q->whereKeyNot($excluding->getKey()))
            ->with('activities')
            ->orderBy('week_start')
            ->get();

        $bestWeek = null;
        $bestMonth = null;
        $metricWeeks = [];
        $metricMonths = [];
        $monthTotals = [];
        $monthMetricTotals = [];

        foreach ($reports as $report) {
            $points = $this->reportPoints($report);
            $weekKey = $report->week_start->toDateString();
            $monthKey = $report->week_start->format('Y-m');

            if ($bestWeek === null || $points > $bestWeek['value']) {
                $bestWeek = ['value' => $points, 'week_start' => $report->week_start->toDateString(), 'week_end' => $report->week_end->toDateString()];
            }

            $monthTotals[$monthKey] = ($monthTotals[$monthKey] ?? 0) + $points;

            foreach (array_keys(self::METRICS) as $key) {
                $value = (int) $report->{$key};
                $metricWeeks[$key] ??= null;
                $metricMonths[$key] ??= null;
                $monthMetricTotals[$key][$monthKey] = ($monthMetricTotals[$key][$monthKey] ?? 0) + $value;

                if ($value > 0 && ($metricWeeks[$key] === null || $value > $metricWeeks[$key]['value'])) {
                    $metricWeeks[$key] = ['value' => $value, 'week_start' => $weekKey, 'week_end' => $report->week_end->toDateString()];
                }
            }
        }

        foreach ($monthTotals as $monthKey => $value) {
            if ($bestMonth === null || $value > $bestMonth['value']) {
                $bestMonth = ['value' => $value, 'month' => $monthKey];
            }
        }

        foreach (array_keys(self::METRICS) as $key) {
            foreach (($monthMetricTotals[$key] ?? []) as $monthKey => $value) {
                if ($value > 0 && ($metricMonths[$key] === null || $value > $metricMonths[$key]['value'])) {
                    $metricMonths[$key] = ['value' => $value, 'month' => $monthKey];
                }
            }
        }

        $property = CrmProperty::query()
            ->where('owner_user_id', $agent->id)
            ->where('status', 'sold')
            ->whereNotNull('final_price_eur')
            ->where('final_price_eur', '>', 0)
            ->orderByDesc('final_price_eur')
            ->orderByDesc('sold_at')
            ->first();

        $streaks = $this->streaks($agent);

        return [
            'best_week_points' => $bestWeek,
            'best_month_points' => $bestMonth,
            'metric_weeks' => $metricWeeks,
            'metric_months' => $metricMonths,
            'most_expensive_property' => $property ? [
                'title' => $property->title,
                'final_price_eur' => (float) $property->final_price_eur,
                'sold_at' => $property->sold_at?->toDateString(),
            ] : null,
            'current_streak' => $streaks['current'],
            'longest_streak' => $streaks['longest'],
        ];
    }

    /**
     * @return array{current: int, longest: int}
     */
    public function streaks(User $agent): array
    {
        $reports = AgentWeeklyReport::query()
            ->where('user_id', $agent->id)
            ->whereNotNull('submitted_at')
            ->orderBy('week_start')
            ->get();

        $onTime = [];
        foreach ($reports as $report) {
            $weekEnd = $report->week_end->copy()->endOfDay();
            if ($report->submitted_at && $report->submitted_at->lte($weekEnd)) {
                $onTime[$report->week_start->toDateString()] = true;
            }
        }

        $longest = 0;
        $run = 0;
        $cursor = null;
        foreach (collect($reports)->sortBy('week_start') as $report) {
            $key = $report->week_start->toDateString();
            if (! isset($onTime[$key])) {
                $run = 0;
                $cursor = null;

                continue;
            }

            $run = ($cursor !== null && $cursor->copy()->addWeek()->isSameDay($report->week_start)) ? $run + 1 : 1;
            $longest = max($longest, $run);
            $cursor = $report->week_start->copy();
        }

        $current = 0;
        $currentWeek = $this->currentWeekStart();
        $currentReport = $this->reportFor($agent, $currentWeek);
        $cursorWeek = ($currentReport && isset($onTime[$currentWeek->toDateString()]))
            ? $currentWeek->copy()
            : $currentWeek->copy()->subWeek();

        while (isset($onTime[$cursorWeek->toDateString()])) {
            $current++;
            $cursorWeek->subWeek();
        }

        return ['current' => $current, 'longest' => $longest];
    }

    /**
     * Record events newly achieved by this report compared with reports from
     * earlier weeks. Stored on the report for notification/celebration use.
     *
     * @return array<string, array<string, mixed>>
     */
    public function newRecordEventsForReport(AgentWeeklyReport $report): array
    {
        if ($report->submitted_at === null) {
            return [];
        }

        $agent = $report->user;
        if (! $agent) {
            return [];
        }

        $report->loadMissing('activities');
        $previous = AgentWeeklyReport::query()
            ->where('user_id', $agent->id)
            ->whereKeyNot($report->getKey())
            ->whereNotNull('submitted_at')
            ->whereDate('week_start', '<', $report->week_start->toDateString())
            ->with('activities')
            ->get();

        $events = [];
        $points = $this->reportPoints($report);

        $prevBestWeekPoints = $previous->map(fn (AgentWeeklyReport $r): int => $this->reportPoints($r))->max() ?? 0;
        if ($points > 0 && $points > $prevBestWeekPoints) {
            $events['points_week'] = [
                'label' => 'Labākā nedēļa pēc punktiem',
                'value' => $points,
                'previous' => $prevBestWeekPoints,
            ];
        }

        $monthKey = $report->week_start->format('Y-m');
        $monthTotals = [];
        foreach ($previous as $r) {
            $key = $r->week_start->format('Y-m');
            $monthTotals[$key] = ($monthTotals[$key] ?? 0) + $this->reportPoints($r);
        }
        $currentMonthTotal = ($monthTotals[$monthKey] ?? 0) + $points;
        $otherMonthMax = collect($monthTotals)->except($monthKey)->max() ?? 0;
        if ($currentMonthTotal > 0 && $currentMonthTotal > $otherMonthMax) {
            $events['points_month'] = [
                'label' => 'Labākais mēnesis pēc punktiem',
                'value' => $currentMonthTotal,
                'previous' => $otherMonthMax,
            ];
        }

        foreach (array_keys(self::METRICS) as $key) {
            $value = (int) $report->{$key};
            if ($value <= 0) {
                continue;
            }

            $prevWeekMax = (int) $previous->max($key);
            if ($value > $prevWeekMax) {
                $events['metric_'.$key.'_week'] = [
                    'label' => self::METRICS[$key]['short'].' nedēļā',
                    'value' => $value,
                    'previous' => $prevWeekMax,
                ];
            }

            $monthSums = [];
            foreach ($previous as $r) {
                $mk = $r->week_start->format('Y-m');
                $monthSums[$mk] = ($monthSums[$mk] ?? 0) + (int) $r->{$key};
            }
            $currentSum = ($monthSums[$monthKey] ?? 0) + $value;
            $otherSumMax = (int) (collect($monthSums)->except($monthKey)->max() ?? 0);
            if ($currentSum > $otherSumMax) {
                $events['metric_'.$key.'_month'] = [
                    'label' => self::METRICS[$key]['short'].' mēnesī',
                    'value' => $currentSum,
                    'previous' => $otherSumMax,
                ];
            }
        }

        return $events;
    }

    /**
     * Average activity level over completed weeks: last 4 weeks, previous 4
     * weeks for trend, and year-to-date.
     *
     * @return array<string, mixed>
     */
    public function averageActivity(User $agent): array
    {
        $currentWeek = $this->currentWeekStart();
        $lastCompleted = $currentWeek->copy()->subWeek();

        $last4 = $this->averageForWeeks($agent, $lastCompleted->copy()->subWeeks(3), $lastCompleted);
        $previous4 = $this->averageForWeeks($agent, $lastCompleted->copy()->subWeeks(7), $lastCompleted->copy()->subWeeks(4));

        $yearStart = $currentWeek->copy()->startOfYear()->startOfWeek(Carbon::MONDAY);
        $yearEnd = $lastCompleted->copy();
        if ($yearEnd->lt($yearStart)) {
            $yearAvg = $this->emptyAverage();
        } else {
            $yearAvg = $this->averageForWeeks($agent, $yearStart, $yearEnd);
        }

        $avgPoints = $last4['weeks'] > 0 ? $last4['avg_points'] : 0.0;
        $pace = self::WEEKLY_PACE;
        $color = $avgPoints >= $pace
            ? 'green'
            : ($avgPoints >= $pace * 0.75 ? 'yellow' : 'red');

        $trend = $previous4['weeks'] > 0
            ? round($last4['avg_points'] - $previous4['avg_points'], 1)
            : 0.0;

        return [
            'last4' => $last4,
            'previous4' => $previous4,
            'year' => $yearAvg,
            'pace' => $pace,
            'color' => $color,
            'trend' => $trend,
            'trend_direction' => $trend > 0.05 ? 'up' : ($trend < -0.05 ? 'down' : 'flat'),
        ];
    }

    /** @return array<string,mixed> */
    private function emptyAverage(): array
    {
        $metrics = [];
        foreach (array_keys(self::METRICS) as $key) {
            $metrics[$key] = 0.0;
        }

        return ['weeks' => 0, 'submitted' => 0, 'avg_points' => 0.0, 'avg_metrics' => $metrics];
    }

    /** @return array<string,mixed> */
    private function averageForWeeks(User $agent, Carbon $from, Carbon $to): array
    {
        if ($from->gt($to)) {
            return $this->emptyAverage();
        }

        $weeks = [];
        $cursor = $from->copy();
        while ($cursor->lte($to)) {
            $weeks[$cursor->toDateString()] = true;
            $cursor->addWeek();
        }

        $reports = AgentWeeklyReport::query()
            ->where('user_id', $agent->id)
            ->whereNotNull('submitted_at')
            ->betweenWeeks($from, $to)
            ->with('activities')
            ->get();

        $weekCount = count($weeks);
        $submitted = $reports->count();
        $sumPoints = 0;
        $metrics = array_fill_keys(array_keys(self::METRICS), 0);

        foreach ($reports as $report) {
            $sumPoints += $this->reportPoints($report);
            foreach (array_keys(self::METRICS) as $key) {
                $metrics[$key] += (int) $report->{$key};
            }
        }

        $avgMetrics = [];
        foreach ($metrics as $key => $value) {
            $avgMetrics[$key] = $weekCount > 0 ? round($value / $weekCount, 1) : 0.0;
        }

        return [
            'weeks' => $weekCount,
            'submitted' => $submitted,
            'avg_points' => $weekCount > 0 ? round($sumPoints / $weekCount, 1) : 0.0,
            'avg_metrics' => $avgMetrics,
        ];
    }

    /** Active agents for admin tables. @return Collection<int, User> */
    public function activeAgents(): Collection
    {
        return User::query()
            ->where(function ($query): void {
                $query->whereIn('role', ['aģents', 'agent'])
                    ->orWhereNull('role')
                    ->orWhere('role', '');
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * Rows for the admin weekly activity table.
     *
     * @return array<string, mixed>
     */
    public function weekTeamRows(Carbon $weekStart): array
    {
        $weekStart = $this->weekStartFor($weekStart);
        $previousWeek = $weekStart->copy()->subWeek();
        $agents = $this->activeAgents();
        $rows = [];
        $totals = array_fill_keys(array_merge(array_keys(self::METRICS), ['points']), 0);
        $submittedCount = 0;

        foreach ($agents as $agent) {
            $report = $this->reportFor($agent, $weekStart);
            $submitted = $report?->isSubmitted() ?? false;
            $prevReport = $this->reportFor($agent, $previousWeek);
            $values = [];
            $previous = [];

            foreach (array_keys(self::METRICS) as $key) {
                $values[$key] = $submitted ? (int) $report->{$key} : 0;
                $previous[$key] = ($prevReport?->isSubmitted() ?? false) ? (int) $prevReport->{$key} : 0;
            }

            $points = $submitted ? $this->reportPoints($report) : 0;
            $prevPoints = ($prevReport?->isSubmitted() ?? false) ? $this->reportPoints($prevReport) : 0;
            $monthPoints = $this->monthPoints($agent, $weekStart->year, $weekStart->month);
            $tier = $this->tierForPoints($monthPoints);

            $deltas = [];
            foreach (array_keys(self::METRICS) as $key) {
                $deltas[$key] = $values[$key] - $previous[$key];
                $totals[$key] += $values[$key];
            }
            $deltas['points'] = $points - $prevPoints;
            $totals['points'] += $points;
            if ($submitted) {
                $submittedCount++;
            }

            $rows[] = [
                'user' => $agent,
                'report' => $report,
                'submitted' => $submitted,
                'values' => $values,
                'points' => $points,
                'deltas' => $deltas,
                'month_points' => $monthPoints,
                'tier' => $tier,
            ];
        }

        return [
            'week_start' => $weekStart,
            'week_end' => $weekStart->copy()->addDays(6),
            'rows' => $rows,
            'totals' => $totals,
            'submitted_count' => $submittedCount,
            'agent_count' => $agents->count(),
        ];
    }

    /**
     * Aggregated rows for a month or year range.
     *
     * @return array<string, mixed>
     */
    public function rangeTeamRows(Carbon $start, Carbon $end, string $periodLabel): array
    {
        $agents = $this->activeAgents();
        $rows = [];
        $totals = array_fill_keys(array_merge(array_keys(self::METRICS), ['points']), 0);

        foreach ($agents as $agent) {
            $reports = AgentWeeklyReport::query()
                ->where('user_id', $agent->id)
                ->whereNotNull('submitted_at')
                ->betweenWeeks($start, $end)
                ->with('activities')
                ->get();

            $values = array_fill_keys(array_keys(self::METRICS), 0);
            $points = 0;
            foreach ($reports as $report) {
                $points += $this->reportPoints($report);
                foreach (array_keys(self::METRICS) as $key) {
                    $values[$key] += (int) $report->{$key};
                }
            }

            $monthPoints = $this->monthPoints($agent, $start->year, $start->month);
            if ($start->month !== $end->month || $start->year !== $end->year) {
                // Gada vai vairāku mēnešu skatā līmenis joprojām atspoguļo
                // kārtējā mēneša punktus, nevis visu gadu kopsummu.
                $monthPoints = $this->monthPoints($agent, now()->year, now()->month);
            }

            foreach (array_keys(self::METRICS) as $key) {
                $totals[$key] += $values[$key];
            }
            $totals['points'] += $points;

            $rows[] = [
                'user' => $agent,
                'report' => null,
                'submitted' => $reports->isNotEmpty(),
                'reports_count' => $reports->count(),
                'values' => $values,
                'points' => $points,
                'deltas' => [],
                'month_points' => $monthPoints,
                'tier' => $this->tierForPoints($monthPoints),
            ];
        }

        return [
            'week_start' => $start,
            'week_end' => $end,
            'period_label' => $periodLabel,
            'rows' => $rows,
            'totals' => $totals,
            'submitted_count' => collect($rows)->where('submitted', true)->count(),
            'agent_count' => $agents->count(),
        ];
    }

    /**
     * Company annual sales overview (used by dashboard and tests).
     *
     * @return array<string, mixed>
     */
    public function companyAnnual(int $year): array
    {
        $current = $this->companyYearStats($year);
        $previous = $this->companyYearStats($year - 1);

        return [
            'year' => $year,
            'current' => $current,
            'previous' => $previous,
            'yoy' => [
                'count_delta' => $current['count'] - $previous['count'],
                'sales_sum_delta' => round($current['sales_sum'] - $previous['sales_sum'], 2),
                'avg_percent_delta' => round($current['avg_commission_percent'] - $previous['avg_commission_percent'], 2),
                'avg_eur_delta' => round($current['avg_commission_eur'] - $previous['avg_commission_eur'], 2),
            ],
        ];
    }

    /** @return array<string,mixed> */
    private function companyYearStats(int $year): array
    {
        $start = Carbon::create($year, 1, 1)->startOfDay();
        $end = Carbon::create($year, 12, 31)->endOfDay();

        $properties = CrmProperty::query()
            ->where('status', 'sold')
            ->whereNotNull('owner_user_id')
            ->where(function ($query) use ($start, $end): void {
                $query->whereBetween('sold_at', [$start, $end])
                    ->orWhere(function ($legacy) use ($start, $end): void {
                        $legacy->whereNull('sold_at')->whereBetween('updated_at', [$start, $end]);
                    });
            })
            ->get(['category', 'sold_at', 'updated_at', 'final_price_eur', 'commission_eur']);

        $count = 0;
        $salesSum = 0.0;
        $commissionSum = 0.0;
        $monthly = [];
        $byCategory = [];

        for ($m = 1; $m <= 12; $m++) {
            $monthly[$m] = ['count' => 0, 'sales_sum' => 0.0, 'commission_sum' => 0.0];
        }

        foreach ($properties as $property) {
            $at = $property->sold_at ?? $property->updated_at;
            if (! $at) {
                continue;
            }

            $final = (float) $property->final_price_eur;
            $commission = (float) $property->commission_eur;
            $month = (int) $at->format('n');
            $category = $property->category ?: 'Cits';

            $count++;
            $salesSum += $final;
            $commissionSum += $commission;
            $monthly[$month]['count']++;
            $monthly[$month]['sales_sum'] += $final;
            $monthly[$month]['commission_sum'] += $commission;
            $byCategory[$category]['count'] = ($byCategory[$category]['count'] ?? 0) + 1;
            $byCategory[$category]['sales_sum'] = ($byCategory[$category]['sales_sum'] ?? 0) + $final;
        }

        $avgPercent = $salesSum > 0 ? round($commissionSum / $salesSum * 100, 2) : 0.0;
        $avgEur = $count > 0 ? round($commissionSum / $count, 2) : 0.0;

        $categories = [];
        foreach (CrmProperty::CATEGORIES as $category) {
            if (isset($byCategory[$category])) {
                $categories[] = [
                    'label' => $category,
                    'count' => $byCategory[$category]['count'],
                    'sales_sum' => round($byCategory[$category]['sales_sum'], 2),
                ];
            }
        }
        foreach ($byCategory as $category => $data) {
            if (! array_key_exists($category, CrmProperty::CATEGORIES)) {
                $categories[] = [
                    'label' => $category,
                    'count' => $data['count'],
                    'sales_sum' => round($data['sales_sum'], 2),
                ];
            }
        }

        return [
            'count' => $count,
            'sales_sum' => round($salesSum, 2),
            'commission_sum' => round($commissionSum, 2),
            'avg_commission_percent' => $avgPercent,
            'avg_commission_eur' => $avgEur,
            'monthly' => $monthly,
            'categories' => $categories,
        ];
    }
}
