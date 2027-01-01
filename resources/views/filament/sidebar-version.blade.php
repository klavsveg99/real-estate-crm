<span class="pdc-version">
    <button type="button" class="pdc-version-trigger" data-pdc-newyear aria-label="CRM 3.0. Laimīgu jauno gadu!">v3.0</button>
    <button type="button" class="pdc-version-trigger pdc-version-icons" data-pdc-newyear aria-label="Laimīgu jauno gadu!"><span aria-hidden="true">🎉</span> <span aria-hidden="true">🎊</span></button>
    <span class="pdc-version-tooltip" role="tooltip">Laimīgu jauno gadu!</span>
</span>
<script>
    (() => {
        if (window.pdcNewYearCelebration) {
            return;
        }

        window.pdcNewYearCelebration = true;

        document.addEventListener('click', (event) => {
            if (! event.target.closest('[data-pdc-newyear]')) {
                return;
            }

            window.dispatchEvent(new CustomEvent('pdc-celebration', {
                detail: {
                    type: 'newyear',
                    title: 'Laimīgu jauno gadu!',
                },
            }));
        });
    })();
</script>
