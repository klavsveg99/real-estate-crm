@php
    $rows = $this->getRows();
    $colorLabels = ['green' => 'Virs tempa', 'yellow' => 'Nedaudz zem tempa', 'red' => 'Būtiski zem tempa'];
@endphp

<x-filament-widgets::widget>
<style>
    .pdc-averages { display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.75rem; min-width: 0; }
    .pdc-averages .pdc-muted { font-size: 0.76rem; color: #6b7280; }
    .dark .pdc-averages .pdc-muted { color: #9ca3af; }
    .pdc-averages .pdc-table-wrap { overflow-x: auto; }
    .pdc-averages table { width: 100%; border-collapse: collapse; font-size: 0.8rem; min-width: 760px; }
    .pdc-averages th { padding: 0.45rem; border-bottom: 1px solid #e5e7eb; font-size: 0.64rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; color: #6b7280; text-align: left; white-space: nowrap; }
    .pdc-averages td { padding: 0.5rem 0.45rem; border-bottom: 1px solid #f3f4f6; color: #111827; white-space: nowrap; }
    .dark .pdc-averages th { color: #9ca3af; border-color: #27303a; }
    .dark .pdc-averages td { color: #e5e7eb; border-color: #1f2831; }
    .pdc-averages .pdc-num { text-align: right; }
    .pdc-averages .pdc-agent-link { font-weight: 600; color: #285854; text-decoration: none; }
    .dark .pdc-averages .pdc-agent-link { color: #98bcb8; }
    .pdc-averages .pdc-agent-link:hover { text-decoration: underline; }
    .pdc-averages .pdc-dot { display: inline-block; width: 0.6rem; height: 0.6rem; border-radius: 999px; margin-right: 0.35rem; }
    .pdc-averages .pdc-dot--green { background: #0f7d60; }
    .pdc-averages .pdc-dot--yellow { background: #d4af37; }
    .pdc-averages .pdc-dot--red { background: #cf2e2e; }
    .pdc-averages .pdc-trend-up { color: #0f7d60; font-weight: 600; }
    .pdc-averages .pdc-trend-down { color: #b45309; font-weight: 600; }
    .pdc-averages .pdc-trend-flat { color: #6b7280; }
</style>

<x-filament::section>
    <div class="pdc-averages">
        <div>
            <div style="font-size:1rem;font-weight:700;color:#111827;" class="pdc-dark-title">Aģentu vidējais aktivitātes līmenis</div>
            <div class="pdc-muted">Pēdējās 4 pabeigtās nedēļas pret tempa mērķi 125 punkti nedēļā. Iekavās norādīts gada vidējais.</div>
        </div>
        <div class="pdc-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Aģents</th>
                        <th class="pdc-num">Vid. punkti / ned.</th>
                        <th class="pdc-num">Jaunas sadarbības</th>
                        <th class="pdc-num">Darījumi</th>
                        <th class="pdc-num">Prezentācijas</th>
                        <th>Temps</th>
                        <th>Tendence</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php
                            $avg = $row['avg']['last4'];
                            $yearAvg = $row['avg']['year'];
                            $trend = $row['avg']['trend'];
                            $dir = $row['avg']['trend_direction'];
                        @endphp
                        <tr>
                            <td><a class="pdc-agent-link" href="{{ \App\Filament\Admin\Resources\UserResource::getUrl('view', ['record' => $row['agent']]) }}">{{ $row['agent']->name }}</a></td>
                            <td class="pdc-num"><strong>{{ number_format($avg['avg_points'], 1, ',', ' ') }}</strong> <span class="pdc-muted">({{ number_format($yearAvg['avg_points'], 1, ',', ' ') }})</span></td>
                            <td class="pdc-num">{{ number_format($avg['avg_metrics']['new_partnerships'] ?? 0, 1, ',', ' ') }} <span class="pdc-muted">({{ number_format($yearAvg['avg_metrics']['new_partnerships'] ?? 0, 1, ',', ' ') }})</span></td>
                            <td class="pdc-num">{{ number_format($avg['avg_metrics']['deals'] ?? 0, 1, ',', ' ') }} <span class="pdc-muted">({{ number_format($yearAvg['avg_metrics']['deals'] ?? 0, 1, ',', ' ') }})</span></td>
                            <td class="pdc-num">{{ number_format($avg['avg_metrics']['presentations'] ?? 0, 1, ',', ' ') }} <span class="pdc-muted">({{ number_format($yearAvg['avg_metrics']['presentations'] ?? 0, 1, ',', ' ') }})</span></td>
                            <td><span class="pdc-dot pdc-dot--{{ $row['avg']['color'] }}"></span>{{ $colorLabels[$row['avg']['color']] ?? '' }}</td>
                            <td>
                                <span class="{{ $dir === 'up' ? 'pdc-trend-up' : ($dir === 'down' ? 'pdc-trend-down' : 'pdc-trend-flat') }}">
                                    <i class="fa-solid {{ $dir === 'up' ? 'fa-arrow-trend-up' : ($dir === 'down' ? 'fa-arrow-trend-down' : 'fa-minus') }}" aria-hidden="true"></i>
                                    {{ $trend >= 0 ? '+' : '' }}{{ number_format($trend, 1, ',', ' ') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="pdc-muted">Nav aktīvu aģentu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament::section>
</x-filament-widgets::widget>
