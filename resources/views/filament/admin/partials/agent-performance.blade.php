@php
    /** @var \App\Models\User $agent */
    $service = app(\App\Services\AgentReports\AgentReportingService::class);
    $currentWeek = $service->currentWeekStart();
    $currentReport = $service->reportFor($agent, $currentWeek);
    $previousReport = $service->reportFor($agent, $currentWeek->copy()->subWeek());
    $currentSubmitted = $currentReport?->isSubmitted() ?? false;
    $previousSubmitted = $previousReport?->isSubmitted() ?? false;

    $weekPoints = $currentSubmitted ? $service->reportPoints($currentReport) : 0;
    $previousWeekPoints = $previousSubmitted ? $service->reportPoints($previousReport) : 0;

    $monthPoints = $service->monthPoints($agent, now()->year, now()->month);
    $monthTier = $service->tierForPoints($monthPoints);
    $effectiveTier = $service->tierForMonth($agent, now());
    $nextTier = $monthTier['next'];
    $elapsedWeeks = min(4, max(1, (int) ceil(now()->day / 7)));
    $paceTarget = $service::WEEKLY_PACE * $elapsedWeeks;
    $paceDelta = $monthPoints - $paceTarget;

    $funnel = $service->funnel($agent, now()->startOfMonth(), now()->endOfMonth());
    $categoryBreakdown = $service->monthCategoryBreakdown($agent, now()->year, now()->month);
    $targetProgress = $service->weekTargetProgress($agent, $currentReport);
    $portfolioBenefit = $nextTier
        ? $service->portfolioBenefit($agent, (float) $nextTier['percent'], (float) $monthTier['percent'])
        : null;
    $recentWeeks = $service->recentWeeks($agent, 12);
    $averages = $service->averageActivity($agent);
    $records = $service->records($agent);
    $monthlyTotals = $service->monthlyTotals($agent, now()->year);
    $weeklyCharts = [];
    foreach (array_merge(['points' => ['short' => 'Punkti']], \App\Services\AgentReports\AgentReportingService::METRICS) as $key => $def) {
        $weeklyCharts[$key] = array_merge(['label' => $def['short']], $service->weeklySeries($agent, $key, 12));
    }
    $money = fn (float|int|null $value, int $decimals = 0): string => number_format((float) ($value ?? 0), $decimals, ',', ' ').' €';
    $monthsShort = ['janv.', 'febr.', 'marts', 'apr.', 'maijs', 'jūn.', 'jūl.', 'aug.', 'sept.', 'okt.', 'nov.', 'dec.'];
    $avgColorLabel = ['green' => 'Virs tempa', 'yellow' => 'Nedaudz zem tempa', 'red' => 'Būtiski zem tempa'][$averages['color']] ?? '';
    $trendIcon = $averages['trend_direction'] === 'up' ? 'fa-arrow-trend-up' : ($averages['trend_direction'] === 'down' ? 'fa-arrow-trend-down' : 'fa-minus');
@endphp

<style>
    .pdc-agent-perf { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; min-width: 0; }
    .pdc-agent-perf > * { min-width: 0; }
    .pdc-agent-perf-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 0.75rem; }
    @media (max-width: 1100px) { .pdc-agent-perf-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 639px) { .pdc-agent-perf-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .pdc-agent-perf .pdc-week-card { min-height: 6.5rem; }
    .pdc-agent-perf .pdc-week-card--main { border: 1px solid #d4af37; background: linear-gradient(180deg, #fffbeb 0%, #ffffff 70%); }
    .dark .pdc-agent-perf .pdc-week-card--main { background: #1e1a0f; border-color: #8a6d1f; }
    .pdc-agent-perf .pdc-week-card-label { font-size: 0.72rem; line-height: 1.2; color: #6b7280; min-height: 2.2em; }
    .dark .pdc-agent-perf .pdc-week-card-label { color: #9ca3af; }
    .pdc-agent-perf .pdc-week-card-value { margin-top: 0.3rem; font-size: 1.6rem; font-weight: 700; color: #111827; line-height: 1.1; }
    .dark .pdc-agent-perf .pdc-week-card-value { color: #f3f4f6; }
    .pdc-agent-perf .pdc-week-delta { margin-top: 0.25rem; font-size: 0.72rem; color: #6b7280; display: inline-flex; align-items: center; gap: 0.25rem; }
    .pdc-agent-perf .pdc-delta-up { color: #0f7d60; }
    .pdc-agent-perf .pdc-delta-down { color: #b45309; }
    .pdc-agent-perf .pdc-perf-two { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); gap: 1rem; }
    @media (max-width: 899px) { .pdc-agent-perf .pdc-perf-two { grid-template-columns: 1fr; } }
    .pdc-agent-perf .pdc-points-top { display: flex; flex-wrap: wrap; align-items: baseline; gap: 0.5rem 1rem; }
    .pdc-agent-perf .pdc-points-big { font-size: 2rem; font-weight: 800; color: #285854; line-height: 1; }
    .dark .pdc-agent-perf .pdc-points-big { color: #98bcb8; }
    .pdc-agent-perf .pdc-tier-badge { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.2rem 0.55rem; border-radius: 999px; background: #f1f6f5; border: 1px solid #bfd6d3; color: #285854; font-size: 0.78rem; font-weight: 700; }
    .dark .pdc-agent-perf .pdc-tier-badge { background: #173a36; border-color: #285854; color: #bfd6d3; }
    .pdc-agent-perf .pdc-progress { height: 0.55rem; border-radius: 999px; background: #e5e7eb; overflow: hidden; margin: 0.65rem 0 0.45rem; }
    .dark .pdc-agent-perf .pdc-progress { background: #27303a; }
    .pdc-agent-perf .pdc-progress > span { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, #285854, #d4af37); }
    .pdc-agent-perf .pdc-muted { font-size: 0.78rem; color: #6b7280; line-height: 1.45; }
    .dark .pdc-agent-perf .pdc-muted { color: #9ca3af; }
    .pdc-agent-perf .pdc-targets { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0.45rem 0.75rem; margin-top: 0.7rem; }
    @media (max-width: 639px) { .pdc-agent-perf .pdc-targets { grid-template-columns: 1fr; } }
    .pdc-agent-perf .pdc-target-label { display: flex; justify-content: space-between; gap: 0.5rem; font-size: 0.74rem; color: #4b5563; }
    .dark .pdc-agent-perf .pdc-target-label { color: #d1d5db; }
    .pdc-agent-perf .pdc-category-results { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.5rem; }
    @media (max-width: 639px) { .pdc-agent-perf .pdc-category-results { grid-template-columns: 1fr; } }
    .pdc-agent-perf .pdc-category-card { padding: 0.55rem 0.65rem; border: 1px solid #e5e7eb; border-radius: 0.55rem; background: #fafafa; }
    .dark .pdc-agent-perf .pdc-category-card { background: #111827; border-color: #27303a; }
    .pdc-agent-perf .pdc-category-label { font-size: 0.78rem; font-weight: 600; color: #374151; }
    .dark .pdc-agent-perf .pdc-category-label { color: #e5e7eb; }
    .pdc-agent-perf .pdc-category-points { font-size: 0.9rem; font-weight: 700; color: #285854; margin-top: 0.15rem; }
    .dark .pdc-agent-perf .pdc-category-points { color: #98bcb8; }
    .pdc-agent-perf .pdc-funnel { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.5rem; align-items: stretch; }
    @media (max-width: 639px) { .pdc-agent-perf .pdc-funnel { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .pdc-agent-perf .pdc-funnel-step { position: relative; padding: 0.65rem; border: 1px solid #e5e7eb; border-radius: 0.65rem; background: #fafafa; }
    .dark .pdc-agent-perf .pdc-funnel-step { background: #111827; border-color: #27303a; }
    .pdc-agent-perf .pdc-funnel-value { font-size: 1.3rem; font-weight: 700; color: #111827; }
    .dark .pdc-agent-perf .pdc-funnel-value { color: #f3f4f6; }
    .pdc-agent-perf .pdc-funnel-label { font-size: 0.72rem; color: #6b7280; }
    .dark .pdc-agent-perf .pdc-funnel-label { color: #9ca3af; }
    .pdc-agent-perf .pdc-funnel-conv { margin-top: 0.25rem; font-size: 0.7rem; color: #285854; font-weight: 600; }
    .dark .pdc-agent-perf .pdc-funnel-conv { color: #98bcb8; }
    .pdc-agent-perf .pdc-charts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.75rem; }
    @media (max-width: 1199px) { .pdc-agent-perf .pdc-charts { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 639px) { .pdc-agent-perf .pdc-charts { grid-template-columns: 1fr; } }
    .pdc-agent-perf .pdc-chart-card { padding: 0.65rem; border: 1px solid #e5e7eb; border-radius: 0.65rem; background: #ffffff; }
    .dark .pdc-agent-perf .pdc-chart-card { background: #111827; border-color: #27303a; }
    .pdc-agent-perf .pdc-chart-head { display: flex; justify-content: space-between; align-items: baseline; gap: 0.5rem; font-size: 0.78rem; font-weight: 600; color: #374151; }
    .dark .pdc-agent-perf .pdc-chart-head { color: #e5e7eb; }
    .pdc-agent-perf .pdc-chart-total { font-size: 0.72rem; font-weight: 500; color: #6b7280; }
    .dark .pdc-agent-perf .pdc-chart-total { color: #9ca3af; }
    .pdc-agent-perf .pdc-chart-bars { display: flex; align-items: flex-end; gap: 3px; height: 3.4rem; margin-top: 0.5rem; }
    .pdc-agent-perf .pdc-chart-bar { flex: 1 1 0; min-height: 2px; background: #285854; border-radius: 2px 2px 0 0; opacity: 0.85; }
    .pdc-agent-perf .pdc-chart-bar--empty { background: #d1d5db; opacity: 0.6; }
    .dark .pdc-agent-perf .pdc-chart-bar--empty { background: #374151; }
    .pdc-agent-perf .pdc-chart-axis { display: flex; justify-content: space-between; margin-top: 0.2rem; font-size: 0.62rem; color: #9ca3af; }
    .pdc-agent-perf .pdc-records { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.65rem; }
    @media (max-width: 899px) { .pdc-agent-perf .pdc-records { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 639px) { .pdc-agent-perf .pdc-records { grid-template-columns: 1fr; } }
    .pdc-agent-perf .pdc-record { padding: 0.65rem 0.75rem; border: 1px solid #e5e7eb; border-radius: 0.65rem; background: #fafafa; }
    .dark .pdc-agent-perf .pdc-record { background: #111827; border-color: #27303a; }
    .pdc-agent-perf .pdc-record-label { font-size: 0.7rem; color: #6b7280; }
    .dark .pdc-agent-perf .pdc-record-label { color: #9ca3af; }
    .pdc-agent-perf .pdc-record-value { margin-top: 0.2rem; font-size: 0.95rem; font-weight: 700; color: #111827; }
    .dark .pdc-agent-perf .pdc-record-value { color: #f3f4f6; }
    .pdc-agent-perf .pdc-record-note { margin-top: 0.15rem; font-size: 0.7rem; color: #6b7280; }
    .dark .pdc-agent-perf .pdc-record-note { color: #9ca3af; }
    .pdc-agent-perf .pdc-avg-row { display: flex; flex-wrap: wrap; gap: 0.75rem 1.5rem; align-items: center; }
    .pdc-agent-perf .pdc-avg-big { font-size: 1.5rem; font-weight: 700; color: #111827; }
    .dark .pdc-agent-perf .pdc-avg-big { color: #f3f4f6; }
    .pdc-agent-perf .pdc-pace-dot { display: inline-block; width: 0.65rem; height: 0.65rem; border-radius: 999px; }
    .pdc-agent-perf .pdc-pace-dot--green { background: #0f7d60; }
    .pdc-agent-perf .pdc-pace-dot--yellow { background: #d4af37; }
    .pdc-agent-perf .pdc-pace-dot--red { background: #cf2e2e; }
    .pdc-agent-perf .pdc-report-table-wrap { overflow-x: auto; }
    .pdc-agent-perf .pdc-mini-table { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
    .pdc-agent-perf .pdc-mini-table th { padding: 0.45rem 0.5rem; border-bottom: 1px solid #e5e7eb; font-size: 0.66rem; font-weight: 600; letter-spacing: 0.03em; text-transform: uppercase; color: #6b7280; text-align: left; white-space: nowrap; }
    .pdc-agent-perf .pdc-mini-table td { padding: 0.45rem 0.5rem; border-bottom: 1px solid #f3f4f6; color: #111827; white-space: nowrap; }
    .pdc-agent-perf .pdc-mini-table tfoot td { border-top: 2px solid #e5e7eb; border-bottom: 0; font-weight: 700; }
    .dark .pdc-agent-perf .pdc-mini-table th { border-color: #27303a; color: #9ca3af; }
    .dark .pdc-agent-perf .pdc-mini-table td { border-color: #1f2831; color: #e5e7eb; }
    .pdc-agent-perf .pdc-num { text-align: right; }
</style>

<div class="pdc-agent-perf">
    <x-filament::section heading="Tekošās nedēļas rādītāji">
        <div class="pdc-agent-perf-grid">
            <div class="fi-wi-stats-overview-stat pdc-week-card">
                <div class="fi-wi-stats-overview-stat-content">
                    <div class="fi-wi-stats-overview-stat-label-ctn">
                        <span class="fi-wi-stats-overview-stat-label pdc-week-card-label">Punkti šonedēļ</span>
                    </div>
                    <div class="fi-wi-stats-overview-stat-value pdc-week-card-value">{{ $weekPoints }}</div>
                    <div class="pdc-week-delta {{ $weekPoints - $previousWeekPoints >= 0 ? 'pdc-delta-up' : 'pdc-delta-down' }}">
                        <i class="fa-solid {{ $weekPoints - $previousWeekPoints >= 0 ? 'fa-arrow-up' : 'fa-arrow-down' }}" aria-hidden="true"></i>
                        {{ $weekPoints - $previousWeekPoints >= 0 ? '+' : '' }}{{ $weekPoints - $previousWeekPoints }}
                    </div>
                    @if (($records['best_week_points']['value'] ?? 0) > $weekPoints)
                        <div class="pdc-muted">Līdz rekordam {{ $records['best_week_points']['value'] - $weekPoints }} p.</div>
                    @elseif ($weekPoints > 0 && ($records['best_week_points']['value'] ?? 0) === $weekPoints)
                        <div class="pdc-muted"><i class="fa-solid fa-trophy" aria-hidden="true"></i> Nedēļas rekords</div>
                    @endif
                </div>
            </div>
            @foreach (\App\Services\AgentReports\AgentReportingService::METRICS as $key => $metric)
                @php
                    $value = $currentSubmitted ? (int) $currentReport->{$key} : 0;
                    $prevValue = $previousSubmitted ? (int) $previousReport->{$key} : 0;
                    $delta = $value - $prevValue;
                @endphp
                <div class="fi-wi-stats-overview-stat pdc-week-card {{ $key === 'new_partnerships' ? 'pdc-week-card--main' : '' }}">
                    <div class="fi-wi-stats-overview-stat-content">
                        <div class="fi-wi-stats-overview-stat-label-ctn">
                            <span class="fi-wi-stats-overview-stat-label pdc-week-card-label">{{ $metric['short'] }}</span>
                        </div>
                        <div class="fi-wi-stats-overview-stat-value pdc-week-card-value">{{ $value }}</div>
                        <div class="pdc-week-delta {{ $delta >= 0 ? 'pdc-delta-up' : 'pdc-delta-down' }}">
                            <i class="fa-solid {{ $delta >= 0 ? 'fa-arrow-up' : 'fa-arrow-down' }}" aria-hidden="true"></i>
                            {{ $delta >= 0 ? '+' : '' }}{{ $delta }}
                        </div>
                        @php $metricRecord = $records['metric_weeks'][$key]['value'] ?? 0; @endphp
                        @if ($metricRecord > $value)
                            <div class="pdc-muted">Līdz rekordam {{ $metricRecord - $value }}</div>
                        @elseif ($value > 0 && $metricRecord === $value)
                            <div class="pdc-muted"><i class="fa-solid fa-trophy" aria-hidden="true"></i> Rekords</div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    <x-filament::section heading="Punkti un komisijas līmenis">
            <div class="pdc-points-top">
                <span class="pdc-points-big">{{ $monthPoints }}</span>
                <span class="pdc-muted">punkti {{ now()->locale('lv')->translatedFormat('F Y') }}</span>
                <span class="pdc-tier-badge"><i class="fa-solid fa-award" aria-hidden="true"></i>{{ $monthTier['label'] }} līmenis</span>
            </div>

            <div class="pdc-progress" role="progressbar" aria-valuenow="{{ $monthTier['progress'] }}" aria-valuemin="0" aria-valuemax="100">
                <span style="width: {{ $monthTier['progress'] }}%"></span>
            </div>

            <div class="pdc-muted">
                @if ($nextTier)
                    Līdz {{ $nextTier['label'] }} līmenim trūkst {{ $nextTier['remaining'] }} punktu. Nākamajā mēnesī tava daļa būs {{ number_format($nextTier['percent'], 0, ',', ' ') }}%.
                @else
                    Zelta līmenis sasniegts. Nākamajā mēnesī tava daļa ir 60%.
                @endif
            </div>

            <div class="pdc-muted" style="margin-top:0.5rem;">
                Šī mēneša komisijām spēkā ir <strong>{{ number_format($effectiveTier['percent'], 0, ',', ' ') }}%</strong> aģenta daļa (pēc iepriekšējā mēneša punktiem).
            </div>

            <div class="pdc-muted" style="margin-top:0.35rem;">
                @if ($paceDelta >= 0)
                    <i class="fa-solid fa-circle-check" aria-hidden="true" style="color:#0f7d60;"></i>
                    Esi grafikā: mēneša temps ir sasniegts.
                @else
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true" style="color:#b45309;"></i>
                    Atpaliec par {{ abs($paceDelta) }} punktiem no mēneša tempa ({{ $service::WEEKLY_PACE }} punkti nedēļā).
                @endif
            </div>

            @if ($nextTier && $portfolioBenefit)
                <div class="pdc-muted" style="margin-top:0.35rem;">
                    @if ($portfolioBenefit['has_data'])
                        Ieguvums no portfeļa: {{ $portfolioBenefit['active_count'] }} {{ $portfolioBenefit['active_count'] === 1 ? 'aktīvs objekts' : 'aktīvi objekti' }} par {{ $money($portfolioBenefit['portfolio_value']) }},
                        aptuvenā komisija {{ $money($portfolioBenefit['estimated_commission'], 2) }} ({{ number_format($portfolioBenefit['rate_percent'], 1, ',', ' ') }}%).
                        Nākamais līmenis no šī portfeļa dos <strong>+{{ $money($portfolioBenefit['extra_eur'], 2) }}</strong> vairāk.
                    @else
                        Ieguvumu eiro nevar aprēķināt: nav aktīvu objektu ar cenu vai vēsturisku komisijas datu.
                    @endif
                </div>
            @endif

            @if ($targetProgress !== [])
                <div class="pdc-targets">
                    @foreach ($targetProgress as $target)
                        <div class="pdc-target">
                            <div class="pdc-target-label">
                                <span>{{ $target['label'] }}</span>
                                <span>Izpildīts {{ $target['actual'] }} no {{ $target['target'] }}</span>
                            </div>
                            <div class="pdc-progress" style="margin:0.3rem 0 0;">
                                <span style="width: {{ $target['percent'] }}%"></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="pdc-category-results" style="margin-top:0.75rem;">
                @foreach ($categoryBreakdown as $categoryKey => $category)
                    <div class="pdc-category-card">
                        <div class="pdc-category-label">{{ $category['label'] }}</div>
                        <div class="pdc-category-points">{{ $category['points'] }} punkti</div>
                        @if ($category['metrics'] !== [])
                            <div class="pdc-muted">
                                @foreach ($category['metrics'] as $metric)
                                    <div>{{ $metric['label'] }}: {{ $metric['value'] }}</div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
    </x-filament::section>

    <x-filament::section heading="Aktivitāte pēdējās 12 nedēļās">
        <div class="pdc-charts">
            @foreach ($weeklyCharts as $chart)
                @php
                    $chartMax = max(1, max($chart['values'] ?: [0]));
                    $chartSum = array_sum($chart['values']);
                @endphp
                <div class="pdc-chart-card">
                    <div class="pdc-chart-head">
                        <span>{{ $chart['label'] }}</span>
                        <span class="pdc-chart-total">{{ $chartSum }}</span>
                    </div>
                    <div class="pdc-chart-bars" aria-hidden="true">
                        @foreach ($chart['values'] as $value)
                            <span class="pdc-chart-bar {{ $value <= 0 ? 'pdc-chart-bar--empty' : '' }}" style="height: {{ $value > 0 ? max(8, round($value / $chartMax * 100)) : 2 }}%"></span>
                        @endforeach
                    </div>
                    <div class="pdc-chart-axis"><span>{{ $chart['labels'][0] ?? '' }}</span><span>{{ end($chart['labels']) }}</span></div>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    <div class="pdc-perf-two">
        <x-filament::section heading="Piltuve">
            <div class="pdc-funnel">
                @foreach ($funnel as $step)
                    <div class="pdc-funnel-step">
                        <div class="pdc-funnel-value">{{ $step['value'] }}</div>
                        <div class="pdc-funnel-label">{{ $step['label'] }}</div>
                        @if ($step['conversion'] !== null)
                            <div class="pdc-funnel-conv">{{ number_format($step['conversion'], 1, ',', ' ') }}%</div>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="pdc-muted" style="margin-top:0.5rem;">Šomēnes. Konversija starp soļiem: uzrunātie klienti -> prezentācijas -> jaunas sadarbības -> darījumi.</div>
        </x-filament::section>

        <x-filament::section heading="Vidējais aktivitātes līmenis">
            <div class="pdc-avg-row">
            <div>
                <div class="pdc-muted">Pēdējās 4 nedēļas</div>
                <div class="pdc-avg-big">{{ number_format($averages['last4']['avg_points'], 1, ',', ' ') }} <span style="font-size:0.8rem;font-weight:500;">punkti / ned.</span></div>
            </div>
            <div>
                <div class="pdc-muted">Temps</div>
                <div style="display:flex;align-items:center;gap:0.4rem;font-weight:600;font-size:0.85rem;">
                    <span class="pdc-pace-dot pdc-pace-dot--{{ $averages['color'] }}"></span>
                    {{ $avgColorLabel }}
                </div>
            </div>
            <div>
                <div class="pdc-muted">Tendence</div>
                <div style="display:flex;align-items:center;gap:0.4rem;font-weight:600;font-size:0.85rem;">
                    <i class="fa-solid {{ $trendIcon }}" aria-hidden="true"></i>
                    {{ $averages['trend'] >= 0 ? '+' : '' }}{{ number_format($averages['trend'], 1, ',', ' ') }}
                </div>
            </div>
            <div>
                <div class="pdc-muted">Šogad vidēji</div>
                <div style="font-weight:600;">{{ number_format($averages['year']['avg_points'], 1, ',', ' ') }} punkti / ned.</div>
            </div>
        </div>
        <div class="pdc-muted" style="margin-top:0.5rem;">
            Vidēji nedēļā: jaunas sadarbības {{ number_format($averages['last4']['avg_metrics']['new_partnerships'] ?? 0, 1, ',', ' ') }},
            darījumi {{ number_format($averages['last4']['avg_metrics']['deals'] ?? 0, 1, ',', ' ') }},
            prezentācijas {{ number_format($averages['last4']['avg_metrics']['presentations'] ?? 0, 1, ',', ' ') }}.
            Tempa mērķis: {{ $service::WEEKLY_PACE }} punkti nedēļā (~500 mēnesī).
        </div>
        <div class="pdc-muted" style="margin-top:0.25rem;">
            Šogad vidēji nedēļā: jaunas sadarbības {{ number_format($averages['year']['avg_metrics']['new_partnerships'] ?? 0, 1, ',', ' ') }},
            darījumi {{ number_format($averages['year']['avg_metrics']['deals'] ?? 0, 1, ',', ' ') }},
            prezentācijas {{ number_format($averages['year']['avg_metrics']['presentations'] ?? 0, 1, ',', ' ') }}.
        </div>
        </x-filament::section>
    </div>

    <x-filament::section heading="Mani rekordi">
        <div class="pdc-records">
            <div class="pdc-record">
                <div class="pdc-record-label">Labākā nedēļa pēc punktiem</div>
                <div class="pdc-record-value">{{ $records['best_week_points']['value'] ?? 0 }} punkti</div>
                <div class="pdc-record-note">
                    @if ($records['best_week_points'])
                        {{ \Illuminate\Support\Carbon::parse($records['best_week_points']['week_start'])->format('d.m') }} - {{ \Illuminate\Support\Carbon::parse($records['best_week_points']['week_end'])->format('d.m.Y') }}
                    @else
                        Vēl nav datu
                    @endif
                </div>
            </div>
            <div class="pdc-record">
                <div class="pdc-record-label">Labākais mēnesis pēc punktiem</div>
                <div class="pdc-record-value">{{ $records['best_month_points']['value'] ?? 0 }} punkti</div>
                <div class="pdc-record-note">
                    @if ($records['best_month_points'])
                        {{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $records['best_month_points']['month'])->locale('lv')->translatedFormat('F Y') }}
                    @else
                        Vēl nav datu
                    @endif
                </div>
            </div>
            <div class="pdc-record">
                <div class="pdc-record-label">Dārgākais pārdotais objekts</div>
                <div class="pdc-record-value">{{ $records['most_expensive_property'] ? $money($records['most_expensive_property']['final_price_eur']) : '-' }}</div>
                <div class="pdc-record-note">{{ $records['most_expensive_property']['title'] ?? 'Vēl nav pārdotu objektu' }}</div>
            </div>
            <div class="pdc-record">
                <div class="pdc-record-label">Sērija (iesniegts laikā)</div>
                <div class="pdc-record-value">{{ $records['current_streak'] }} {{ $records['current_streak'] === 1 ? 'nedēļa' : 'nedēļas' }} pēc kārtas</div>
                <div class="pdc-record-note">Garākā sērija: {{ $records['longest_streak'] }} {{ $records['longest_streak'] === 1 ? 'nedēļa' : 'nedēļas' }}</div>
            </div>
            @foreach (\App\Services\AgentReports\AgentReportingService::METRICS as $key => $metric)
                <div class="pdc-record">
                    <div class="pdc-record-label">{{ $metric['short'] }} - labākā nedēļa</div>
                    <div class="pdc-record-value">{{ $records['metric_weeks'][$key]['value'] ?? 0 }}</div>
                    <div class="pdc-record-note">
                        @if ($records['metric_weeks'][$key] ?? null)
                            Nedēļa: {{ \Illuminate\Support\Carbon::parse($records['metric_weeks'][$key]['week_start'])->format('d.m.Y') }}
                        @else
                            Vēl nav datu
                        @endif
                        @if ($records['metric_months'][$key] ?? null)
                            <br>Mēnesis: {{ $records['metric_months'][$key]['value'] }} ({{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $records['metric_months'][$key]['month'])->format('m.Y') }})
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    <x-filament::section heading="Nedēļu rezultāti">
        <div class="pdc-report-table-wrap">
            <table class="pdc-mini-table">
                <thead>
                    <tr>
                        <th>Nedēļa</th>
                        <th>Statuss</th>
                        <th class="pdc-num">Punkti</th>
                        @foreach (\App\Services\AgentReports\AgentReportingService::METRICS as $metric)
                            <th class="pdc-num">{{ $metric['short'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach (array_reverse($recentWeeks) as $weekRow)
                        <tr>
                            <td>{{ $weekRow['label'] }}</td>
                            <td>
                                @if ($weekRow['status'] === 'submitted')
                                    <span class="pdc-muted">Iesniegts</span>
                                @elseif ($weekRow['status'] === 'current')
                                    <span class="pdc-muted">Tekošā nedēļa</span>
                                @else
                                    <span class="pdc-muted">Nav iesniegts</span>
                                @endif
                            </td>
                            <td class="pdc-num">{{ $weekRow['points'] }}</td>
                            @foreach (array_keys(\App\Services\AgentReports\AgentReportingService::METRICS) as $key)
                                <td class="pdc-num">{{ $weekRow['metrics'][$key] }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <x-filament::section heading="Mēnešu kopsummas - {{ now()->year }}">
        <div class="pdc-report-table-wrap">
            <table class="pdc-mini-table">
                <thead>
                    <tr>
                        <th>Mēnesis</th>
                        <th class="pdc-num">Punkti</th>
                        @foreach (\App\Services\AgentReports\AgentReportingService::METRICS as $metric)
                            <th class="pdc-num">{{ $metric['short'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @php $yearTotals = ['points' => 0] + array_fill_keys(array_keys(\App\Services\AgentReports\AgentReportingService::METRICS), 0); @endphp
                    @foreach ($monthlyTotals as $row)
                        @php
                            $yearTotals['points'] += $row['points'];
                            foreach (array_keys(\App\Services\AgentReports\AgentReportingService::METRICS) as $key) { $yearTotals[$key] += $row[$key]; }
                        @endphp
                        <tr>
                            <td>{{ $row['label'] }}</td>
                            <td class="pdc-num">{{ $row['points'] }}</td>
                            @foreach (array_keys(\App\Services\AgentReports\AgentReportingService::METRICS) as $key)
                                <td class="pdc-num">{{ $row[$key] }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>Kopā</td>
                        <td class="pdc-num">{{ $yearTotals['points'] }}</td>
                        @foreach (array_keys(\App\Services\AgentReports\AgentReportingService::METRICS) as $key)
                            <td class="pdc-num">{{ $yearTotals[$key] }}</td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-filament::section>
</div>
