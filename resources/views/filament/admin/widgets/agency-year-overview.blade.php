@php
    $data = $this->getData();
    $stats = $data['stats'];
    $cur = $stats['current'];
    $prev = $stats['previous'];
    $yoy = $stats['yoy'];
    $yearOptions = $this->getYearOptions();
    $funnel = $data['funnel'];
    $money = fn (float|int|null $value, int $decimals = 0): string => number_format((float) ($value ?? 0), $decimals, ',', ' ').' €';
    $percent = fn (float|int|null $value): string => number_format((float) ($value ?? 0), 1, ',', ' ').'%';
    $months = ['janv.', 'febr.', 'marts', 'apr.', 'maijs', 'jūn.', 'jūl.', 'aug.', 'sept.', 'okt.', 'nov.', 'dec.'];

    $countSeries = [];
    $salesSeries = [];
    $commissionSeries = [];
    foreach ($cur['monthly'] as $month => $row) {
        $countSeries[] = $row['count'];
        $salesSeries[] = $row['sales_sum'];
        $commissionSeries[] = $row['sales_sum'] > 0 ? round($row['commission_sum'] / $row['sales_sum'] * 100, 1) : 0;
    }

    $palette = ['#285854', '#4a7f78', '#d4af37', '#0f7d60', '#7c6f5a', '#98bcb8', '#6c9d97'];
    $totalCount = array_sum(array_column($cur['categories'], 'count'));
    $segments = [];
    $offset = 0;
    $legend = [];
    foreach ($cur['categories'] as $i => $cat) {
        $share = $totalCount > 0 ? $cat['count'] / $totalCount * 100 : 0;
        $color = $palette[$i % count($palette)];
        $segments[] = $color.' '.round($offset, 2).'% '.round($offset + $share, 2).'%';
        $offset += $share;
        $legend[] = ['label' => $cat['label'], 'count' => $cat['count'], 'share' => $share, 'color' => $color];
    }
    $donutStyle = $segments ? 'conic-gradient('.implode(', ', $segments).')' : 'conic-gradient(#e5e7eb 0% 100%)';

    $maxSales = max(1, max($cur['monthly'] ? array_map(fn ($m) => $m['sales_sum'], $cur['monthly']) : [0]));
    $sparkMax = fn (array $values): float => max(1, max($values ?: [0]));
@endphp

<x-filament-widgets::widget>
<style>
    .pdc-year-overview { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; min-width: 0; }
    .pdc-year-overview .pdc-year-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem; }
    .pdc-year-overview .pdc-year-title { font-size: 1rem; font-weight: 700; color: #111827; }
    .dark .pdc-year-overview .pdc-year-title { color: #f3f4f6; }
    .pdc-year-overview .pdc-muted { font-size: 0.78rem; color: #6b7280; line-height: 1.4; }
    .dark .pdc-year-overview .pdc-muted { color: #9ca3af; }
    .pdc-year-overview select { border: 1px solid #d1d5db; border-radius: 0.5rem; background: #fff; color: #111827; padding: 0.4rem 0.6rem; font-size: 0.85rem; }
    .dark .pdc-year-overview select { background: #111827; border-color: #374151; color: #f3f4f6; }
    .pdc-year-overview .pdc-kpi-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.85rem; }
    @media (max-width: 899px) { .pdc-year-overview .pdc-kpi-grid { grid-template-columns: 1fr; } }
    .pdc-year-overview .pdc-kpi-card { padding: 1rem; border: 1px solid #e5e7eb; border-radius: 0.85rem; background: #ffffff; box-shadow: 0 1px 2px rgba(0,0,0,0.03); }
    .dark .pdc-year-overview .pdc-kpi-card { background: #111827; border-color: #27303a; }
    .pdc-year-overview .pdc-kpi-label { font-size: 0.78rem; font-weight: 600; color: #6b7280; }
    .dark .pdc-year-overview .pdc-kpi-label { color: #9ca3af; }
    .pdc-year-overview .pdc-kpi-value { margin-top: 0.35rem; font-size: 1.45rem; font-weight: 800; color: #111827; line-height: 1.15; white-space: nowrap; }
    .dark .pdc-year-overview .pdc-kpi-value { color: #f3f4f6; }
    .pdc-year-overview .pdc-kpi-sub { margin-top: 0.25rem; font-size: 0.78rem; color: #6b7280; display: flex; flex-wrap: wrap; align-items: center; gap: 0.35rem; }
    .dark .pdc-year-overview .pdc-kpi-sub { color: #9ca3af; }
    .pdc-year-overview .pdc-yoy-up { color: #0f7d60; font-weight: 600; }
    .pdc-year-overview .pdc-yoy-down { color: #b45309; font-weight: 600; }
    .pdc-year-overview .pdc-spark { display: flex; align-items: flex-end; gap: 3px; height: 2.4rem; margin-top: 0.65rem; }
    .pdc-year-overview .pdc-spark span { flex: 1 1 0; background: #bfd6d3; border-radius: 2px 2px 0 0; min-height: 2px; }
    .dark .pdc-year-overview .pdc-spark span { background: #285854; }
    .pdc-year-overview .pdc-charts-grid { display: grid; grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.4fr); gap: 1rem; }
    @media (max-width: 899px) { .pdc-year-overview .pdc-charts-grid { grid-template-columns: 1fr; } }
    .pdc-year-overview .pdc-panel { padding: 0.85rem; border: 1px solid #e5e7eb; border-radius: 0.75rem; background: #ffffff; }
    .dark .pdc-year-overview .pdc-panel { background: #111827; border-color: #27303a; }
    .pdc-year-overview .pdc-panel-heading { font-size: 0.82rem; font-weight: 600; color: #374151; margin-bottom: 0.65rem; }
    .dark .pdc-year-overview .pdc-panel-heading { color: #e5e7eb; }
    .pdc-year-overview .pdc-donut-wrap { display: flex; flex-wrap: wrap; align-items: center; gap: 1rem; }
    .pdc-year-overview .pdc-donut { position: relative; width: 9.5rem; height: 9.5rem; flex: none; border-radius: 999px; }
    .pdc-year-overview .pdc-donut-hole { position: absolute; inset: 24%; border-radius: 999px; background: #ffffff; display: flex; flex-direction: column; align-items: center; justify-content: center; }
    .dark .pdc-year-overview .pdc-donut-hole { background: #111827; }
    .pdc-year-overview .pdc-donut-total { font-size: 1.35rem; font-weight: 700; color: #111827; line-height: 1; }
    .dark .pdc-year-overview .pdc-donut-total { color: #f3f4f6; }
    .pdc-year-overview .pdc-donut-caption { font-size: 0.62rem; color: #6b7280; margin-top: 0.15rem; }
    .dark .pdc-year-overview .pdc-donut-caption { color: #9ca3af; }
    .pdc-year-overview .pdc-legend { display: grid; gap: 0.3rem; font-size: 0.78rem; min-width: 9rem; flex: 1 1 9rem; }
    .pdc-year-overview .pdc-legend-row { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; }
    .pdc-year-overview .pdc-legend-label { display: inline-flex; align-items: center; gap: 0.4rem; color: #374151; }
    .dark .pdc-year-overview .pdc-legend-label { color: #e5e7eb; }
    .pdc-year-overview .pdc-legend-dot { width: 0.55rem; height: 0.55rem; border-radius: 999px; flex: none; }
    .pdc-year-overview .pdc-legend-val { color: #6b7280; white-space: nowrap; }
    .dark .pdc-year-overview .pdc-legend-val { color: #9ca3af; }
    .pdc-year-overview .pdc-bars { display: flex; align-items: flex-end; gap: 0.45rem; height: 8.5rem; }
    .pdc-year-overview .pdc-bar-col { flex: 1 1 0; display: flex; flex-direction: column; align-items: center; gap: 0.25rem; height: 100%; justify-content: flex-end; min-width: 0; }
    .pdc-year-overview .pdc-bar-col .pdc-bar { width: 100%; max-width: 2.1rem; background: #285854; border-radius: 3px 3px 0 0; min-height: 2px; }
    .pdc-year-overview .pdc-bar-col .pdc-bar-label { font-size: 0.6rem; color: #6b7280; white-space: nowrap; }
    .dark .pdc-year-overview .pdc-bar-col .pdc-bar-label { color: #9ca3af; }
    .pdc-year-overview .pdc-funnel { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.5rem; }
    @media (max-width: 639px) { .pdc-year-overview .pdc-funnel { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .pdc-year-overview .pdc-funnel-step { padding: 0.6rem; border: 1px solid #e5e7eb; border-radius: 0.6rem; background: #fafafa; }
    .dark .pdc-year-overview .pdc-funnel-step { background: #111827; border-color: #27303a; }
    .pdc-year-overview .pdc-funnel-val { font-size: 1.25rem; font-weight: 700; color: #111827; }
    .dark .pdc-year-overview .pdc-funnel-val { color: #f3f4f6; }
    .pdc-year-overview .pdc-funnel-lbl { font-size: 0.7rem; color: #6b7280; }
    .dark .pdc-year-overview .pdc-funnel-lbl { color: #9ca3af; }
    .pdc-year-overview .pdc-funnel-conv { margin-top: 0.2rem; font-size: 0.68rem; font-weight: 600; color: #285854; }
    .dark .pdc-year-overview .pdc-funnel-conv { color: #98bcb8; }
</style>

<x-filament::section>
    <div class="pdc-year-overview">
        <div class="pdc-year-head">
            <div>
                <div class="pdc-year-title">Uzņēmuma gada rādītāji</div>
                <div class="pdc-muted">Pārdotie objekti, pārdošanas summa un vidējā komisija</div>
            </div>
            <label style="display:inline-flex;align-items:center;gap:0.45rem;font-size:0.8rem;font-weight:600;color:#4b5563;">
                <span>Gads</span>
                <select wire:model.live="year">
                    @foreach ($yearOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <div class="pdc-kpi-grid">
            <div class="pdc-kpi-card">
                <div class="pdc-kpi-label">Pārdoti objekti šogad</div>
                <div class="pdc-kpi-value">{{ $cur['count'] }}</div>
                <div class="pdc-kpi-sub">
                    @if ($yoy['count_delta'] >= 0)
                        <span class="pdc-yoy-up"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i> +{{ $yoy['count_delta'] }}</span>
                    @else
                        <span class="pdc-yoy-down"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i> {{ $yoy['count_delta'] }}</span>
                    @endif
                    <span>pret {{ $year - 1 }}. gadu ({{ $prev['count'] }})</span>
                </div>
                <div class="pdc-spark" aria-hidden="true">
                    @foreach ($countSeries as $value)
                        <span style="height: {{ $value > 0 ? max(8, round($value / $sparkMax($countSeries) * 100)) : 2 }}%"></span>
                    @endforeach
                </div>
            </div>
            <div class="pdc-kpi-card">
                <div class="pdc-kpi-label">Pārdošanas summa šogad</div>
                <div class="pdc-kpi-value">{{ $money($cur['sales_sum']) }}</div>
                <div class="pdc-kpi-sub">
                    @if ($yoy['sales_sum_delta'] >= 0)
                        <span class="pdc-yoy-up"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i> +{{ $money($yoy['sales_sum_delta']) }}</span>
                    @else
                        <span class="pdc-yoy-down"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i> {{ $money($yoy['sales_sum_delta']) }}</span>
                    @endif
                    <span>pret {{ $year - 1 }}. gadu</span>
                </div>
                <div class="pdc-spark" aria-hidden="true">
                    @foreach ($salesSeries as $value)
                        <span style="height: {{ $value > 0 ? max(8, round($value / $sparkMax($salesSeries) * 100)) : 2 }}%"></span>
                    @endforeach
                </div>
            </div>
            <div class="pdc-kpi-card">
                <div class="pdc-kpi-label">Vidējā komisija</div>
                <div class="pdc-kpi-value">{{ $percent($cur['avg_commission_percent']) }} <span style="font-size:0.95rem;font-weight:600;color:#6b7280;">- {{ $money($cur['avg_commission_eur']) }}</span></div>
                <div class="pdc-kpi-sub">
                    @if ($yoy['avg_percent_delta'] >= 0)
                        <span class="pdc-yoy-up"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i> +{{ number_format($yoy['avg_percent_delta'], 1, ',', ' ') }} pp</span>
                    @else
                        <span class="pdc-yoy-down"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i> {{ number_format($yoy['avg_percent_delta'], 1, ',', ' ') }} pp</span>
                    @endif
                    <span>pret {{ $year - 1 }}. gadu</span>
                </div>
                <div class="pdc-spark" aria-hidden="true">
                    @foreach ($commissionSeries as $value)
                        <span style="height: {{ $value > 0 ? max(8, round($value / $sparkMax($commissionSeries) * 100)) : 2 }}%"></span>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="pdc-charts-grid">
            <div class="pdc-panel">
                <div class="pdc-panel-heading">Pārdotie objekti pa veidiem</div>
                @if ($cur['categories'] === [])
                    <div class="pdc-muted">Šogad vēl nav pārdotu objektu.</div>
                @else
                    <div class="pdc-donut-wrap">
                        <div class="pdc-donut" style="background: {{ $donutStyle }};" role="img" aria-label="Pārdotie objekti pa veidiem">
                            <div class="pdc-donut-hole">
                                <div class="pdc-donut-total">{{ $cur['count'] }}</div>
                                <div class="pdc-donut-caption">objekti</div>
                            </div>
                        </div>
                        <div class="pdc-legend">
                            @foreach ($legend as $item)
                                <div class="pdc-legend-row">
                                    <span class="pdc-legend-label"><span class="pdc-legend-dot" style="background:{{ $item['color'] }};"></span>{{ $item['label'] }}</span>
                                    <span class="pdc-legend-val">{{ $item['count'] }} ({{ number_format($item['share'], 0) }}%)</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
            <div class="pdc-panel">
                <div class="pdc-panel-heading">Pārdošanas summa pa mēnešiem</div>
                <div class="pdc-bars" aria-hidden="true">
                    @foreach ($cur['monthly'] as $month => $row)
                        <div class="pdc-bar-col" title="{{ $months[$month - 1] }}: {{ $money($row['sales_sum']) }}">
                            <div class="pdc-bar" style="height: {{ $row['sales_sum'] > 0 ? max(3, round($row['sales_sum'] / $maxSales * 100)) : 1 }}%"></div>
                            <div class="pdc-bar-label">{{ $months[$month - 1] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="pdc-panel">
            <div class="pdc-panel-heading">Piltuve - {{ $year }}</div>
            <div class="pdc-funnel">
                @foreach ($funnel as $step)
                    <div class="pdc-funnel-step">
                        <div class="pdc-funnel-val">{{ $step['value'] }}</div>
                        <div class="pdc-funnel-lbl">{{ $step['label'] }}</div>
                        @if ($step['conversion'] !== null)
                            <div class="pdc-funnel-conv">{{ number_format($step['conversion'], 1, ',', ' ') }}%</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-filament::section>
</x-filament-widgets::widget>
