<x-filament::section
    heading="Zināšanu bāze"
    description="Kursi un materiāli, kas obligāti vai piešķirti lietotājam"
>
    <div class="pdc-agent-stats">
        <div class="fi-wi-stats-overview-stat">
            <div class="fi-wi-stats-overview-stat-content">
                <div class="fi-wi-stats-overview-stat-label-ctn">
                    <span class="fi-wi-stats-overview-stat-label">Piešķirti kursi</span>
                </div>
                <div class="fi-wi-stats-overview-stat-value">{{ count($knowledge['assigned']) }}</div>
            </div>
        </div>
        <div class="fi-wi-stats-overview-stat">
            <div class="fi-wi-stats-overview-stat-content">
                <div class="fi-wi-stats-overview-stat-label-ctn">
                    <span class="fi-wi-stats-overview-stat-label">Pabeigti kursi</span>
                </div>
                <div class="fi-wi-stats-overview-stat-value">{{ $knowledge['completed'] }}</div>
            </div>
        </div>
        <div class="fi-wi-stats-overview-stat">
            <div class="fi-wi-stats-overview-stat-content">
                <div class="fi-wi-stats-overview-stat-label-ctn">
                    <span class="fi-wi-stats-overview-stat-label">Materiāli</span>
                </div>
                <div class="fi-wi-stats-overview-stat-value">{{ count($knowledge['materials']) }}</div>
            </div>
        </div>
        <div class="fi-wi-stats-overview-stat">
            <div class="fi-wi-stats-overview-stat-content">
                <div class="fi-wi-stats-overview-stat-label-ctn">
                    <span class="fi-wi-stats-overview-stat-label">Pabeigti materiāli</span>
                </div>
                <div class="fi-wi-stats-overview-stat-value">{{ $knowledge['materials_completed'] }}</div>
            </div>
        </div>
    </div>
</x-filament::section>
