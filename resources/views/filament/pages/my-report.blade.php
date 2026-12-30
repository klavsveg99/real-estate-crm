@php
    $service = $this->service();
    $user = auth()->user();
    $week = $service->weekStartFor($this->weekStart ?: now());
    $canEdit = $service->isAgentWeekEditable($week);
    $report = $service->reportFor($user, $week);
    $activities = $this->activities;
    $autoPartnershipsLive = $service->autoNewPartnerships($user, $week);
    $autoDealsLive = $service->autoDeals($user, $week);
    $autoPartnerships = $report ? (int) $report->auto_new_partnerships : $autoPartnershipsLive;
    $autoDeals = $report ? (int) $report->auto_deals : $autoDealsLive;
    $weekOptions = $this->weekOptions();
    $isCurrentWeek = $week->isSameDay($service->currentWeekStart());
    $beforeFriday = $isCurrentWeek && now()->lt($week->copy()->addDays(4)->startOfDay());

    $previewPoints = 0;
    $previewCategoryPoints = array_fill_keys(array_keys(\App\Models\AgentLeadActivity::CATEGORIES), 0);
    foreach ($activities as $activity) {
        $quantity = max(0, (int) ($this->quantities[$activity->id] ?? 0));
        $points = $activity->pointsForQuantity($quantity);
        $previewPoints += $points;
        $previewCategoryPoints[$activity->category] = ($previewCategoryPoints[$activity->category] ?? 0) + $points;
    }
@endphp

<x-filament-panels::page>
    <style>
        .pdc-my-report { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; min-width: 0; }
        .pdc-my-report > * { min-width: 0; }
        .pdc-my-report .pdc-form-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.85rem 1rem; border: 1px solid #e5e7eb; border-radius: 0.75rem; background: #f8fafc; }
        .dark .pdc-my-report .pdc-form-bar { background: #111827; border-color: #27303a; }
        .pdc-my-report .pdc-form-bar label { display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; font-weight: 600; color: #374151; flex: 1 1 auto; min-width: 0; }
        .pdc-my-report .pdc-form-bar label select { flex: 1 1 auto; min-width: 0; width: auto; }
        .dark .pdc-my-report .pdc-form-bar label { color: #e5e7eb; }
        @media (max-width: 639px) {
            .pdc-my-report .pdc-form-bar { align-items: flex-start; }
            .pdc-my-report .pdc-form-bar label { width: 100%; }
        }
        .pdc-my-report select, .pdc-my-report input[type="number"], .pdc-my-report textarea { border: 1px solid #d1d5db; border-radius: 0.5rem; background: #ffffff; color: #111827; padding: 0.4rem 0.55rem; font-size: 0.85rem; width: 100%; }
        .dark .pdc-my-report select, .dark .pdc-my-report input[type="number"], .dark .pdc-my-report textarea { background: #111827; border-color: #374151; color: #f3f4f6; }
        .pdc-my-report select:focus, .pdc-my-report input[type="number"]:focus, .pdc-my-report textarea:focus { outline: 2px solid #285854; outline-offset: 1px; border-color: #285854; }
        .pdc-my-report button:focus-visible { outline: 2px solid #285854; outline-offset: 2px; }
        .pdc-my-report .pdc-muted { font-size: 0.78rem; color: #6b7280; line-height: 1.45; }
        .dark .pdc-my-report .pdc-muted { color: #9ca3af; }
        .pdc-my-report .pdc-inline-top { display: flex; flex-wrap: wrap; gap: 0.5rem 1rem; align-items: center; }
        .pdc-my-report .pdc-edited-badge { display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.1rem 0.45rem; border: 1px solid #f59e0b; border-radius: 999px; background: #fffbeb; color: #92400e; font-size: 0.68rem; font-weight: 600; }
        .dark .pdc-my-report .pdc-edited-badge { background: #3b2a08; color: #fcd34d; border-color: #92400e; }
        .pdc-my-report .pdc-metrics-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem; }
        @media (max-width: 767px) { .pdc-my-report .pdc-metrics-grid { grid-template-columns: 1fr; } }
        .pdc-my-report .pdc-metric { padding: 0.75rem; border: 1px solid #e5e7eb; border-radius: 0.75rem; background: #ffffff; }
        .dark .pdc-my-report .pdc-metric { background: #111827; border-color: #27303a; }
        .pdc-my-report .pdc-metric--main { border-color: #d4af37; }
        .pdc-my-report .pdc-metric-label { font-size: 0.8rem; font-weight: 600; color: #374151; line-height: 1.3; }
        .dark .pdc-my-report .pdc-metric-label { color: #f3f4f6; }
        .pdc-my-report .pdc-stepper { display: flex; align-items: stretch; gap: 0.35rem; margin-top: 0.55rem; min-width: 0; width: 100%; }
        .pdc-my-report .pdc-step-btn { flex: none; display: inline-flex; align-items: center; justify-content: center; width: 2.5rem; border: 1px solid #d1d5db; border-radius: 0.5rem; background: #f9fafb; color: #111827; font-size: 1rem; cursor: pointer; }
        .dark .pdc-my-report .pdc-step-btn { background: #1f2937; border-color: #374151; color: #f3f4f6; }
        .pdc-my-report .pdc-step-btn:disabled { opacity: 0.45; cursor: not-allowed; }
        .pdc-my-report .pdc-step-btn:hover:not(:disabled) { background: #eef4f2; border-color: #98bcb8; }
        .dark .pdc-my-report .pdc-step-btn:hover:not(:disabled) { background: #27303a; }
        .pdc-my-report .pdc-stepper input { flex: 1 1 auto; min-width: 0; width: auto; text-align: center; font-size: 1.05rem; font-weight: 700; }
        .pdc-my-report .pdc-activity-group { margin-top: 0.75rem; }
        .pdc-my-report .pdc-activity-group:first-child { margin-top: 0; }
        .pdc-my-report .pdc-activity-group-title { display: flex; justify-content: space-between; align-items: baseline; gap: 0.5rem; padding: 0.35rem 0; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: #285854; border-bottom: 1px solid #e5e7eb; }
        .dark .pdc-my-report .pdc-activity-group-title { color: #98bcb8; border-color: #27303a; }
        .pdc-my-report .pdc-activity-row { display: grid; grid-template-columns: minmax(0, 1fr) 11.5rem 5rem; gap: 0.75rem; align-items: center; padding: 0.6rem 0; border-bottom: 1px solid #f3f4f6; }
        .dark .pdc-my-report .pdc-activity-row { border-color: #1f2831; }
        @media (max-width: 767px) { .pdc-my-report .pdc-activity-row { grid-template-columns: minmax(0, 1fr) 8.5rem; } .pdc-my-report .pdc-activity-row .pdc-activity-points { grid-column: 1 / -1; text-align: left; } }
        .pdc-my-report .pdc-activity-name { font-size: 0.85rem; font-weight: 500; color: #111827; line-height: 1.35; }
        .dark .pdc-my-report .pdc-activity-name { color: #f3f4f6; }
        .pdc-my-report .pdc-activity-points { font-size: 0.8rem; font-weight: 700; color: #285854; text-align: right; white-space: nowrap; }
        .dark .pdc-my-report .pdc-activity-points { color: #98bcb8; }
        .pdc-my-report .pdc-total-line { display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; margin-top: 0.85rem; padding: 0.65rem 0.75rem; border-radius: 0.6rem; background: #f1f6f5; color: #285854; font-size: 0.85rem; font-weight: 600; }
        .dark .pdc-my-report .pdc-total-line { background: #173a36; color: #bfd6d3; }
        .pdc-my-report .pdc-save-btn { display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.6rem 1rem; border: 0; border-radius: 0.55rem; background: #285854; color: #ffffff; font-weight: 600; font-size: 0.88rem; cursor: pointer; }
        .pdc-my-report .pdc-save-btn:hover:not(:disabled) { background: #1e4843; }
        .pdc-my-report .pdc-save-btn:disabled { opacity: 0.55; cursor: not-allowed; }
        .pdc-my-report .pdc-disabled-note { padding: 0.65rem 0.75rem; border-radius: 0.6rem; border: 1px solid #e5e7eb; background: #f9fafb; font-size: 0.8rem; color: #4b5563; }
        .dark .pdc-my-report .pdc-disabled-note { background: #111827; border-color: #27303a; color: #9ca3af; }
        .pdc-my-report .pdc-form-footer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; margin-top: 0.85rem; }
    </style>

    <div class="pdc-my-report">
        <x-filament::section heading="Nedēļas atskaite">
            <div class="pdc-form-bar">
                <label for="pdc-report-week">
                    <span>Nedēļa</span>
                    <select id="pdc-report-week" wire:model.live="weekStart">
                        @foreach ($weekOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="pdc-inline-top">
                    @if ($report?->isSubmitted())
                        <span class="pdc-muted"><i class="fa-solid fa-circle-check" aria-hidden="true" style="color:#0f7d60;"></i> Iesniegts {{ $report->submitted_at->format('d.m.Y H:i') }}</span>
                    @else
                        <span class="pdc-muted">Vēl nav iesniegts</span>
                    @endif
                    <span class="pdc-muted">Termiņš: svētdien, 23:59</span>
                </div>
            </div>

            @if ($beforeFriday)
                <div class="pdc-disabled-note" style="margin-top:0.75rem;">Atskaiti par šo nedēļu var aizpildīt no piektdienas.</div>
            @elseif (! $canEdit && $isCurrentWeek)
                <div class="pdc-disabled-note" style="margin-top:0.75rem;">Šī nedēļa ir slēgta labošanai. Pēc termiņa atskaiti var labot tikai administrators.</div>
            @elseif (! $canEdit && $isCurrentWeek === false)
                <div class="pdc-disabled-note" style="margin-top:0.75rem;">Atskaiti par iepriekšējo nedēļu var labot tikai administrators.</div>
            @endif

            <div class="pdc-metrics-grid" style="margin-top:0.85rem;">
                @foreach (\App\Services\AgentReports\AgentReportingService::METRICS as $key => $metric)
                    @php
                        $value = (int) ($this->metrics[$key] ?? 0);
                        $isAuto = in_array($key, ['new_partnerships', 'deals'], true);
                        $autoValue = $key === 'new_partnerships' ? $autoPartnerships : ($key === 'deals' ? $autoDeals : null);
                        $isEdited = $isAuto && $value !== $autoValue;
                    @endphp
                    <div class="pdc-metric {{ $key === 'new_partnerships' ? 'pdc-metric--main' : '' }}">
                        <div class="pdc-metric-label">{{ $metric['label'] }}</div>
                        <div class="pdc-stepper">
                            <button type="button" class="pdc-step-btn" wire:click="decrementMetric('{{ $key }}')" @disabled(! $canEdit) aria-label="Samazināt: {{ $metric['short'] }}">-</button>
                            <input type="number" min="0" inputmode="numeric" wire:model.live.debounce.250ms="metrics.{{ $key }}" @disabled(! $canEdit) aria-label="{{ $metric['short'] }}">
                            <button type="button" class="pdc-step-btn" wire:click="incrementMetric('{{ $key }}')" @disabled(! $canEdit) aria-label="Palielināt: {{ $metric['short'] }}">+</button>
                        </div>
                        @if ($isAuto)
                            <div class="pdc-muted" style="margin-top:0.4rem;">
                                CRM automātiski: {{ $autoValue }}
                                @if ($isEdited)
                                    <span class="pdc-edited-badge"><i class="fa-solid fa-pen" aria-hidden="true"></i>Labots</span>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        <x-filament::section heading="Līdu iegūšanas darbības">
            @foreach (\App\Models\AgentLeadActivity::CATEGORIES as $categoryKey => $categoryLabel)
                @php $group = $activities->where('category', $categoryKey); @endphp
                @if ($group->isNotEmpty())
                    <div class="pdc-activity-group">
                        <div class="pdc-activity-group-title">
                            <span>{{ $categoryLabel }}</span>
                            <span>{{ $previewCategoryPoints[$categoryKey] ?? 0 }} punkti</span>
                        </div>
                        @foreach ($group as $activity)
                            @php
                                $quantity = max(0, (int) ($this->quantities[$activity->id] ?? 0));
                                $points = $activity->pointsForQuantity($quantity);
                            @endphp
                            <div class="pdc-activity-row">
                                <div>
                                    <div class="pdc-activity-name">{{ $activity->name }}</div>
                                    <div class="pdc-muted">{{ $activity->pointsHint() }}</div>
                                </div>
                                <div class="pdc-stepper" style="margin-top:0;">
                                    <button type="button" class="pdc-step-btn" wire:click="decrementActivity({{ $activity->id }})" @disabled(! $canEdit) aria-label="Samazināt: {{ $activity->name }}">-</button>
                                    <input type="number" min="0" inputmode="numeric" wire:model.live.debounce.250ms="quantities.{{ $activity->id }}" @disabled(! $canEdit) aria-label="{{ $activity->name }}">
                                    <button type="button" class="pdc-step-btn" wire:click="incrementActivity({{ $activity->id }})" @disabled(! $canEdit) aria-label="Palielināt: {{ $activity->name }}">+</button>
                                </div>
                                <div class="pdc-activity-points">{{ $points }} p.</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endforeach

            <div class="pdc-total-line">
                <span>Punkti kopā</span>
                <span>{{ $previewPoints }} punkti</span>
            </div>

            <div style="margin-top:0.85rem;">
                <label for="pdc-report-comment" class="pdc-metric-label">Komentārs (nav obligāts)</label>
                <textarea id="pdc-report-comment" rows="3" maxlength="1000" wire:model="comment" @disabled(! $canEdit) style="margin-top:0.35rem;" placeholder="Īss komentārs par nedēļu"></textarea>
            </div>

            <div class="pdc-form-footer">
                <div class="pdc-muted">
                    @if ($canEdit)
                        Atskaiti vari labot līdz svētdienas 23:59. Pēc tam to var mainīt tikai administrators.
                    @endif
                </div>
                <button type="button" class="pdc-save-btn" wire:click="saveReport" wire:loading.attr="disabled" @disabled(! $canEdit)>
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                    <span wire:loading.remove wire:target="saveReport">Saglabāt atskaiti</span>
                    <span wire:loading wire:target="saveReport">Saglabā...</span>
                </button>
            </div>
        </x-filament::section>

        @include('filament.admin.partials.agent-performance', ['agent' => $user])
    </div>
</x-filament-panels::page>
