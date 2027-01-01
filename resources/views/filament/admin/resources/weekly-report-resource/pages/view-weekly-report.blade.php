@php
    $data = $this->getReportData();
    $record = $data['record'];
    $agent = $data['agent'];
    $categories = $data['categories'];
    $entries = $data['entries'];
    $activities = $data['activities'];
    $previewPoints = 0;
    foreach ($activities as $activity) {
        $previewPoints += $this->previewPoints($activity);
    }
@endphp

<x-filament-panels::page>
    <style>
        .pdc-admin-report { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; min-width: 0; }
        .pdc-admin-report > * { min-width: 0; }
        .pdc-admin-report .pdc-report-head { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.75rem; padding: 0.85rem 1rem; border: 1px solid #e5e7eb; border-radius: 0.75rem; background: #f8fafc; }
        .dark .pdc-admin-report .pdc-report-head { background: #111827; border-color: #27303a; }
        .pdc-admin-report .pdc-muted { font-size: 0.78rem; color: #6b7280; line-height: 1.45; }
        .dark .pdc-admin-report .pdc-muted { color: #9ca3af; }
        .pdc-admin-report .pdc-head-title { font-size: 1rem; font-weight: 700; color: #111827; }
        .dark .pdc-admin-report .pdc-head-title { color: #f3f4f6; }
        .pdc-admin-report select, .pdc-admin-report input[type="number"], .pdc-admin-report textarea { border: 1px solid #d1d5db; border-radius: 0.45rem; background: #ffffff; color: #111827; padding: 0.35rem 0.5rem; font-size: 0.82rem; width: 100%; }
        .dark .pdc-admin-report select, .dark .pdc-admin-report input[type="number"], .dark .pdc-admin-report textarea { background: #111827; border-color: #374151; color: #f3f4f6; }
        .pdc-admin-report .pdc-metrics-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.65rem; }
        @media (max-width: 899px) { .pdc-admin-report .pdc-metrics-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 639px) { .pdc-admin-report .pdc-metrics-grid { grid-template-columns: 1fr; } }
        .pdc-admin-report .pdc-metric { padding: 0.65rem; border: 1px solid #e5e7eb; border-radius: 0.65rem; background: #ffffff; }
        .dark .pdc-admin-report .pdc-metric { background: #111827; border-color: #27303a; }
        .pdc-admin-report .pdc-metric--main { border-color: #d4af37; grid-column: 1 / -1; }
        .pdc-admin-report .pdc-metric-label { font-size: 0.78rem; font-weight: 600; color: #374151; margin-bottom: 0.35rem; }
        .dark .pdc-admin-report .pdc-metric-label { color: #e5e7eb; }
        .pdc-admin-report .pdc-edited-badge { display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.1rem 0.45rem; border: 1px solid #f59e0b; border-radius: 999px; background: #fffbeb; color: #92400e; font-size: 0.68rem; font-weight: 600; }
        .dark .pdc-admin-report .pdc-edited-badge { background: #3b2a08; color: #fcd34d; border-color: #92400e; }
        .pdc-admin-report .pdc-group-title { margin-top: 0.8rem; padding-bottom: 0.3rem; border-bottom: 1px solid #e5e7eb; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: #285854; display: flex; justify-content: space-between; gap: 0.5rem; }
        .dark .pdc-admin-report .pdc-group-title { color: #98bcb8; border-color: #27303a; }
        .pdc-admin-report .pdc-activity-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
        .pdc-admin-report .pdc-activity-table th { text-align: left; padding: 0.45rem 0.4rem; font-size: 0.68rem; color: #6b7280; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; }
        .dark .pdc-admin-report .pdc-activity-table th { color: #9ca3af; }
        .pdc-admin-report .pdc-activity-table td { padding: 0.45rem 0.4rem; border-top: 1px solid #f3f4f6; vertical-align: middle; color: #111827; }
        .dark .pdc-admin-report .pdc-activity-table td { border-color: #1f2831; color: #e5e7eb; }
        .pdc-admin-report .pdc-num { text-align: right; }
        .pdc-admin-report .pdc-total-line { display: flex; justify-content: space-between; align-items: center; margin-top: 0.75rem; padding: 0.6rem 0.75rem; border-radius: 0.55rem; background: #f1f6f5; color: #285854; font-weight: 600; font-size: 0.85rem; }
        .dark .pdc-admin-report .pdc-total-line { background: #173a36; color: #bfd6d3; }
        .pdc-admin-report .pdc-save-btn { display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.55rem 0.95rem; border: 0; border-radius: 0.5rem; background: #285854; color: #fff; font-weight: 600; font-size: 0.86rem; cursor: pointer; }
        .pdc-admin-report .pdc-save-btn:hover { background: #1e4843; }
        .pdc-admin-report .pdc-history-row { display: flex; flex-wrap: wrap; gap: 0.35rem 0.75rem; align-items: baseline; padding: 0.45rem 0; border-top: 1px solid #f3f4f6; font-size: 0.78rem; color: #374151; }
        .dark .pdc-admin-report .pdc-history-row { color: #e5e7eb; border-color: #1f2831; }
        .pdc-admin-report .pdc-status-select { max-width: 9rem; }
    </style>

    <div class="pdc-admin-report">
        <div class="pdc-report-head">
            <div>
                <div class="pdc-head-title">{{ $agent?->name }} - {{ $record->weekLabel() }}</div>
                <div class="pdc-muted">
                    Iesniegts: {{ $record->submitted_at?->format('d.m.Y H:i') ?? 'Nav iesniegts' }}
                    @if ($data['partnerships_edited'])
                        <span class="pdc-edited-badge" style="margin-left:0.35rem;">Jaunas sadarbības: CRM {{ $data['auto_partnerships'] }}, aģents {{ $record->new_partnerships }}</span>
                    @endif
                    @if ($data['deals_edited'])
                        <span class="pdc-edited-badge" style="margin-left:0.35rem;">Darījumi: CRM {{ $data['auto_deals'] }}, aģents {{ $record->deals }}</span>
                    @endif
                </div>
            </div>
            <div style="text-align:right;">
                <div class="pdc-muted">Punkti</div>
                <div class="pdc-head-title">{{ $previewPoints }}</div>
            </div>
        </div>

        <x-filament::section heading="Rādītāji">
            <div class="pdc-metrics-grid">
                @foreach (\App\Services\AgentReports\AgentReportingService::METRICS as $key => $metric)
                    @php
                        $isAuto = in_array($key, ['new_partnerships', 'deals'], true);
                        $autoValue = $key === 'new_partnerships' ? $data['auto_partnerships'] : ($key === 'deals' ? $data['auto_deals'] : null);
                    @endphp
                    <div class="pdc-metric {{ $key === 'new_partnerships' ? 'pdc-metric--main' : '' }}">
                        <div class="pdc-metric-label">{{ $metric['label'] }}</div>
                        <input type="number" min="0" wire:model.live.debounce.250ms="metrics.{{ $key }}" aria-label="{{ $metric['short'] }}">
                        @if ($isAuto)
                            <div class="pdc-muted" style="margin-top:0.3rem;">
                                CRM automātiski: {{ $autoValue }}
                                @if ((int) ($this->metrics[$key] ?? 0) !== (int) $autoValue)
                                    <span class="pdc-edited-badge"><i class="fa-solid fa-pen" aria-hidden="true"></i>Labots</span>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        <x-filament::section heading="Līdu iegūšanas darbības">
            @foreach ($categories as $categoryKey => $categoryLabel)
                @php $group = $activities->where('category', $categoryKey); @endphp
                @if ($group->isNotEmpty())
                    <div class="pdc-group-title"><span>{{ $categoryLabel }}</span></div>
                    <div class="pdc-report-table-wrap" style="overflow-x:auto;">
                        <table class="pdc-activity-table">
                            <thead>
                                <tr>
                                    <th>Darbība</th>
                                    <th>Daudzums</th>
                                    <th>Statuss</th>
                                    <th class="pdc-num">Punkti</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($group as $activity)
                                    @php $entry = $entries->get($activity->id); @endphp
                                    <tr>
                                        <td>
                                            <div style="font-weight:500;">{{ $entry?->name ?? $activity->name }}</div>
                                            @php
                                                $unitSizeLabel = (int) ($entry?->unit_size ?? $activity->unit_size);
                                                $unitPointsLabel = (int) ($entry?->points_per_unit ?? $activity->points_per_unit);
                                            @endphp
                                            <div class="pdc-muted">
                                                {{ $unitSizeLabel }} {{ $unitSizeLabel === 1 ? 'vienība' : 'vienības' }} = {{ $unitPointsLabel }} p.
                                                @if ($entry?->admin_edited)
                                                    <span class="pdc-edited-badge"><i class="fa-solid fa-pen" aria-hidden="true"></i>Laboja administrators</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td style="width:8rem;">
                                            <input type="number" min="0" wire:model.live.debounce.250ms="quantities.{{ $activity->id }}" aria-label="{{ $activity->name }}">
                                        </td>
                                        <td style="width:9rem;">
                                            <select class="pdc-status-select" wire:model.live="statuses.{{ $activity->id }}" aria-label="Statuss: {{ $activity->name }}">
                                                <option value="accepted">Pieņemts</option>
                                                <option value="rejected">Noraidīts</option>
                                            </select>
                                        </td>
                                        <td class="pdc-num" style="font-weight:700;width:5rem;">{{ $this->previewPoints($activity) }} p.</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @endforeach

            <div class="pdc-total-line">
                <span>Punkti kopā</span>
                <span>{{ $previewPoints }}</span>
            </div>

            <div style="margin-top:0.8rem;">
                <div class="pdc-metric-label">Komentārs</div>
                <textarea rows="3" maxlength="1000" wire:model="comment">{{ $this->comment }}</textarea>
            </div>

            <div style="margin-top:0.8rem;display:flex;justify-content:flex-end;">
                <button type="button" class="pdc-save-btn" wire:click="saveReport" wire:loading.attr="disabled">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                    <span wire:loading.remove wire:target="saveReport">Saglabāt izmaiņas</span>
                    <span wire:loading wire:target="saveReport">Saglabā...</span>
                </button>
            </div>
        </x-filament::section>

        @if (! empty($data['history']))
            <x-filament::section heading="Labojumu vēsture" collapsible collapsed>
                @foreach ($data['history'] as $log)
                    <div class="pdc-history-row">
                        <span style="font-weight:600;">{{ $log['time'] }}</span>
                        <span>{{ $log['actor'] }}</span>
                        <span>{{ $log['action'] === 'create' ? 'Izveidoja' : 'Laboja' }}</span>
                        @if ($log['points'] !== null)
                            <span>Punkti: {{ $log['points'] }}</span>
                        @endif
                        @if (! empty($log['metrics']))
                            <span class="pdc-muted">
                                Prezentācijas: {{ $log['metrics']['presentations'] ?? 0 }},
                                Sadarbības: {{ $log['metrics']['new_partnerships'] ?? 0 }},
                                Darījumi: {{ $log['metrics']['deals'] ?? 0 }}
                            </span>
                        @endif
                    </div>
                @endforeach
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
