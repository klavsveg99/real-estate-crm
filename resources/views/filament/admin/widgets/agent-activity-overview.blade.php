@php
    $payload = $this->getData();
    $data = $payload['data'];
    $isWeek = $payload['is_week'];
    $metrics = \App\Services\AgentReports\AgentReportingService::METRICS;
    $rows = $data['rows'];
    $totals = $data['totals'];
    $funnel = $payload['funnel'];
    $service = app(\App\Services\AgentReports\AgentReportingService::class);
    $funnelLabels = ['contacted_prospects' => 'Uzrunātie klienti', 'presentations' => 'Prezentācijas', 'new_partnerships' => 'Jaunas sadarbības', 'deals' => 'Darījumi'];
    $periodTitle = $data['period_label'] ?? ($data['week_start']->format('d.m').' - '.$data['week_end']->format('d.m.Y'));
    $companyWeekly = $payload['company_weekly'];
    $companyMax = max(1, max($companyWeekly['values'] ?: [0]));
    $companyTotal = array_sum($companyWeekly['values']);
    $metricOptions = $this->metricOptions();
@endphp

<x-filament-widgets::widget>
<style>
    .pdc-team-overview { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; min-width: 0; }
    .pdc-team-overview .pdc-team-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem; }
    .pdc-team-overview .pdc-team-title { font-size: 1rem; font-weight: 700; color: #111827; }
    .dark .pdc-team-overview .pdc-team-title { color: #f3f4f6; }
    .pdc-team-overview .pdc-muted { font-size: 0.76rem; color: #6b7280; line-height: 1.4; }
    .dark .pdc-team-overview .pdc-muted { color: #9ca3af; }
    .pdc-team-overview .pdc-team-controls { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; }
    .pdc-team-overview select, .pdc-team-overview input[type="month"] { border: 1px solid #d1d5db; border-radius: 0.45rem; background: #fff; color: #111827; padding: 0.35rem 0.5rem; font-size: 0.8rem; }
    .dark .pdc-team-overview select, .dark .pdc-team-overview input[type="month"] { background: #111827; border-color: #374151; color: #f3f4f6; }
    .pdc-team-overview .pdc-period-tabs { display: inline-flex; border: 1px solid #d1d5db; border-radius: 0.5rem; overflow: hidden; }
    .dark .pdc-team-overview .pdc-period-tabs { border-color: #374151; }
    .pdc-team-overview .pdc-period-tab { padding: 0.35rem 0.65rem; background: #fff; color: #374151; border: 0; border-right: 1px solid #e5e7eb; font-size: 0.78rem; font-weight: 600; cursor: pointer; }
    .dark .pdc-team-overview .pdc-period-tab { background: #111827; color: #e5e7eb; border-color: #374151; }
    .pdc-team-overview .pdc-period-tab:last-child { border-right: 0; }
    .pdc-team-overview .pdc-period-tab.is-active { background: #285854; color: #fff; }
    .pdc-team-overview .pdc-table-wrap { overflow-x: auto; }
    .pdc-team-overview table { width: 100%; border-collapse: collapse; font-size: 0.8rem; min-width: 1040px; }
    .pdc-team-overview th { padding: 0.45rem 0.45rem; border-bottom: 1px solid #e5e7eb; font-size: 0.64rem; font-weight: 600; letter-spacing: 0.03em; text-transform: uppercase; color: #6b7280; text-align: left; white-space: nowrap; }
    .pdc-team-overview td { padding: 0.5rem 0.45rem; border-bottom: 1px solid #f3f4f6; color: #111827; vertical-align: middle; }
    .dark .pdc-team-overview th { color: #9ca3af; border-color: #27303a; }
    .dark .pdc-team-overview td { color: #e5e7eb; border-color: #1f2831; }
    .pdc-team-overview tfoot td { border-top: 2px solid #e5e7eb; border-bottom: 0; font-weight: 700; }
    .dark .pdc-team-overview tfoot td { border-color: #27303a; }
    .pdc-team-overview .pdc-num { text-align: right; white-space: nowrap; }
    .pdc-team-overview .pdc-agent-link { font-weight: 600; color: #285854; text-decoration: none; white-space: nowrap; }
    .dark .pdc-team-overview .pdc-agent-link { color: #98bcb8; }
    .pdc-team-overview .pdc-agent-link:hover { text-decoration: underline; }
    .pdc-team-overview .pdc-delta { display: inline-flex; align-items: center; gap: 0.15rem; margin-left: 0.2rem; font-size: 0.64rem; font-weight: 600; }
    .pdc-team-overview .pdc-delta--up { color: #0f7d60; }
    .pdc-team-overview .pdc-delta--down { color: #b45309; }
    .pdc-team-overview .pdc-delta--flat { color: #9ca3af; }
    .pdc-team-overview .pdc-status { display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.12rem 0.45rem; border-radius: 999px; font-size: 0.68rem; font-weight: 600; white-space: nowrap; }
    .pdc-team-overview .pdc-status--ok { background: #eef7f4; color: #1e6b58; }
    .pdc-team-overview .pdc-status--missing { background: #fff7ed; color: #9a3412; }
    .dark .pdc-team-overview .pdc-status--ok { background: #173a36; color: #bfd6d3; }
    .dark .pdc-team-overview .pdc-status--missing { background: #3b2a08; color: #fcd34d; }
    .pdc-team-overview .pdc-tier-cell { min-width: 8.5rem; }
    .pdc-team-overview .pdc-tier-label { font-size: 0.72rem; font-weight: 600; color: #374151; display: flex; justify-content: space-between; gap: 0.35rem; }
    .dark .pdc-team-overview .pdc-tier-label { color: #e5e7eb; }
    .pdc-team-overview .pdc-mini-progress { height: 0.32rem; border-radius: 999px; background: #e5e7eb; overflow: hidden; margin-top: 0.22rem; }
    .dark .pdc-team-overview .pdc-mini-progress { background: #27303a; }
    .pdc-team-overview .pdc-mini-progress span { display: block; height: 100%; background: #285854; border-radius: 999px; }
    .pdc-team-overview .pdc-main-col { font-weight: 700; }
    .pdc-team-overview .pdc-panel-heading { font-size: 0.82rem; font-weight: 600; color: #374151; }
    .dark .pdc-team-overview .pdc-panel-heading { color: #e5e7eb; }
    .pdc-team-overview .pdc-company-weekly { padding: 0.65rem 0.75rem; border: 1px solid #e5e7eb; border-radius: 0.65rem; background: #fafafa; }
    .dark .pdc-team-overview .pdc-company-weekly { background: #111827; border-color: #27303a; }
    .pdc-team-overview .pdc-company-weekly-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 0.5rem; }
    .pdc-team-overview .pdc-company-weekly-head select { font-size: 0.78rem; }
    .pdc-team-overview .pdc-company-bars { display: flex; align-items: flex-end; gap: 0.4rem; height: 8.5rem; margin-top: 0.65rem; }
    .pdc-team-overview .pdc-company-bar-col { flex: 1 1 0; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; gap: 0.25rem; height: 100%; min-width: 0; }
    .pdc-team-overview .pdc-company-bar { width: 100%; max-width: 2.2rem; min-height: 2px; border-radius: 3px 3px 0 0; background: #285854; }
    .pdc-team-overview .pdc-company-bar-label { font-size: 0.58rem; color: #6b7280; white-space: nowrap; }
    .dark .pdc-team-overview .pdc-company-bar-label { color: #9ca3af; }
    .pdc-team-overview .pdc-funnel { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.5rem; }
    @media (max-width: 639px) { .pdc-team-overview .pdc-funnel { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .pdc-team-overview .pdc-funnel-step { padding: 0.6rem; border: 1px solid #e5e7eb; border-radius: 0.6rem; background: #fafafa; }
    .dark .pdc-team-overview .pdc-funnel-step { background: #111827; border-color: #27303a; }
    .pdc-team-overview .pdc-funnel-val { font-size: 1.2rem; font-weight: 700; }
    .pdc-team-overview .pdc-funnel-lbl { font-size: 0.7rem; color: #6b7280; }
    .dark .pdc-team-overview .pdc-funnel-lbl { color: #9ca3af; }
    .pdc-team-overview .pdc-funnel-conv { margin-top: 0.2rem; font-size: 0.68rem; font-weight: 600; color: #285854; }
    .dark .pdc-team-overview .pdc-funnel-conv { color: #98bcb8; }
</style>

<x-filament::section>
    <div class="pdc-team-overview">
        <div class="pdc-team-head">
            <div>
                <div class="pdc-team-title">Aģentu nedēļas aktivitātes</div>
                <div class="pdc-muted">Atskaišu statuss, rādītāji, punkti un līmenis</div>
            </div>
            <div class="pdc-team-controls">
                <div class="pdc-period-tabs" role="tablist" aria-label="Periods">
                    @foreach (['week' => 'Nedēļa', 'month' => 'Mēnesis', 'year' => 'Gads'] as $value => $label)
                        <button type="button" class="pdc-period-tab {{ $payload['period'] === $value ? 'is-active' : '' }}" wire:click="$set('period', '{{ $value }}')" aria-pressed="{{ $payload['period'] === $value ? 'true' : 'false' }}">{{ $label }}</button>
                    @endforeach
                </div>
                @if ($payload['period'] === 'week')
                    <select wire:model.live="weekStart" aria-label="Izvēlies nedēļu">
                        @foreach ($this->weekOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                @elseif ($payload['period'] === 'month')
                    <input type="month" wire:model.live="month" aria-label="Izvēlies mēnesi">
                @else
                    <select wire:model.live="year" aria-label="Izvēlies gadu">
                        @foreach ($this->yearOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
        </div>

        <div class="pdc-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Aģents</th>
                        <th>Statuss</th>
                        @foreach ($metrics as $metric)
                            <th class="pdc-num">{{ $metric['short'] }}</th>
                        @endforeach
                        <th class="pdc-num">Punkti</th>
                        <th>Mēneša līmenis</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td><a class="pdc-agent-link" href="{{ \App\Filament\Admin\Resources\UserResource::getUrl('view', ['record' => $row['user']]) }}">{{ $row['user']->name }}</a></td>
                            <td>
                                @if ($isWeek)
                                    @if ($row['submitted'])
                                        <span class="pdc-status pdc-status--ok"><i class="fa-solid fa-check" aria-hidden="true"></i>Iesniegts</span>
                                    @else
                                        <span class="pdc-status pdc-status--missing"><i class="fa-solid fa-clock" aria-hidden="true"></i>Nav iesniegts</span>
                                    @endif
                                @else
                                    <span class="pdc-status {{ $row['submitted'] ? 'pdc-status--ok' : 'pdc-status--missing' }}">{{ $row['reports_count'] }} atsk.</span>
                                @endif
                            </td>
                            @foreach ($metrics as $key => $metric)
                                <td class="pdc-num {{ in_array($key, ['new_partnerships', 'deals'], true) ? 'pdc-main-col' : '' }}">
                                    {{ $row['values'][$key] }}
                                    @if ($isWeek)
                                        @php $delta = $row['deltas'][$key] ?? 0; @endphp
                                        <span class="pdc-delta {{ $delta > 0 ? 'pdc-delta--up' : ($delta < 0 ? 'pdc-delta--down' : 'pdc-delta--flat') }}">
                                            <i class="fa-solid {{ $delta > 0 ? 'fa-arrow-up' : ($delta < 0 ? 'fa-arrow-down' : 'fa-minus') }}" aria-hidden="true"></i>{{ $delta > 0 ? '+' : '' }}{{ $delta }}
                                        </span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="pdc-num pdc-main-col">
                                {{ $row['points'] }}
                                @if ($isWeek)
                                    @php $pd = $row['deltas']['points'] ?? 0; @endphp
                                    <span class="pdc-delta {{ $pd > 0 ? 'pdc-delta--up' : ($pd < 0 ? 'pdc-delta--down' : 'pdc-delta--flat') }}">
                                        <i class="fa-solid {{ $pd > 0 ? 'fa-arrow-up' : ($pd < 0 ? 'fa-arrow-down' : 'fa-minus') }}" aria-hidden="true"></i>{{ $pd > 0 ? '+' : '' }}{{ $pd }}
                                    </span>
                                @endif
                            </td>
                            <td class="pdc-tier-cell">
                                <div class="pdc-tier-label">
                                    <span>{{ $row['tier']['label'] }}</span>
                                    <span>{{ number_format($row['month_points'], 0, ',', ' ') }} p.</span>
                                </div>
                                <div class="pdc-mini-progress"><span style="width: {{ $row['tier']['progress'] }}%"></span></div>
                                <div class="pdc-muted" style="font-size:0.65rem;">
                                    @if ($row['tier']['next'])
                                        Līdz {{ $row['tier']['next']['label'] }}: {{ $row['tier']['next']['remaining'] }}
                                    @else
                                        Maksimālais līmenis
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>Kopā</td>
                        <td>{{ $data['submitted_count'] }} / {{ $data['agent_count'] }}</td>
                        @foreach ($metrics as $key => $metric)
                            <td class="pdc-num">{{ $totals[$key] ?? 0 }}</td>
                        @endforeach
                        <td class="pdc-num">{{ $totals['points'] ?? 0 }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="pdc-company-weekly">
            <div class="pdc-company-weekly-head">
                <div>
                    <div class="pdc-panel-heading" style="margin-bottom:0.15rem;">Visas aģentūras rādītāji pa nedēļām</div>
                    <div class="pdc-muted">Pēdējās 12 nedēļas, kopsumma: {{ $companyTotal }}</div>
                </div>
                <select wire:model.live="metric" aria-label="Izvēlies rādītāju">
                    @foreach ($metricOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pdc-company-bars" aria-hidden="true">
                @foreach ($companyWeekly['values'] as $index => $value)
                    <div class="pdc-company-bar-col" title="{{ $companyWeekly['labels'][$index] }}: {{ $value }}">
                        <div class="pdc-company-bar" style="height: {{ $value > 0 ? max(4, round($value / $companyMax * 100)) : 1 }}%"></div>
                        <div class="pdc-company-bar-label">{{ $companyWeekly['labels'][$index] ?? '' }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div>
            <div class="pdc-muted" style="margin-bottom:0.4rem;">Uzņēmuma piltuve - {{ $periodTitle }}</div>
            <div class="pdc-funnel">
                @foreach ($funnel as $step)
                    <div class="pdc-funnel-step">
                        <div class="pdc-funnel-val">{{ $step['value'] }}</div>
                        <div class="pdc-funnel-lbl">{{ $funnelLabels[$step['key']] ?? $step['label'] }}</div>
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
