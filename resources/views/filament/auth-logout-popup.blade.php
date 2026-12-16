@auth
    <style>
        [hidden] { display: none !important; }

        .pdc-feature-popup {
            position: fixed;
            inset: 0;
            z-index: 56;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .pdc-feature-popup-overlay {
            position: fixed;
            inset: 0;
            z-index: 40;
            background: rgb(0 0 0 / 0.6);
        }

        .pdc-feature-popup-window {
            position: relative;
            z-index: 50;
            width: min(30rem, 100%);
            max-height: calc(100dvh - 2rem);
            overflow-y: auto;
            padding: 1.25rem;
            border: 1px solid #e5e7eb;
            border-radius: 0.75rem;
            background: #ffffff;
            color: #111827;
            box-shadow: 0 25px 50px -12px rgb(0 0 0 / 0.35);
        }

        .pdc-feature-popup-head {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
        }

        .pdc-feature-popup-kicker {
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--pdc-primary);
        }

        .pdc-feature-popup-title {
            margin: 0.15rem 0 0;
            font-size: 1.25rem;
            font-weight: 700;
            line-height: 1.3;
        }

        .pdc-feature-popup-close {
            display: inline-flex;
            flex: none;
            align-items: center;
            justify-content: center;
            width: 1.75rem;
            height: 1.75rem;
            margin-left: auto;
            border: 1px solid #e5e7eb;
            border-radius: 9999px;
            background: #f3f4f6;
            color: #4b5563;
            cursor: pointer;
        }

        .pdc-feature-popup-close svg { width: 0.875rem; height: 0.875rem; }

        .pdc-feature-popup-body {
            margin-top: 0.75rem;
            font-size: 0.875rem;
            line-height: 1.55;
            color: #374151;
        }

        .pdc-feature-popup-foot {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-start;
            gap: 0.5rem;
            margin-top: 1.1rem;
        }

        body.pdc-feature-popup-lock { overflow: hidden !important; }

        .dark .pdc-feature-popup-window { border-color: #374151; background: #111827; color: #f3f4f6; }
        .dark .pdc-feature-popup-kicker { color: #8fc4be; }
        .dark .pdc-feature-popup-close { border-color: #374151; background: #1f2937; color: #d1d5db; }
        .dark .pdc-feature-popup-body { color: #d1d5db; }
    </style>

    <div class="pdc-feature-popup" data-pdc-auth-logout hidden>
        <div class="pdc-feature-popup-overlay"></div>

        <div
            class="pdc-feature-popup-window"
            role="dialog"
            aria-modal="true"
            aria-labelledby="pdc-auth-logout-title"
        >
            <div class="pdc-feature-popup-head">
                <div>
                    <div class="pdc-feature-popup-kicker">Sesija</div>
                    <h2 class="pdc-feature-popup-title" id="pdc-auth-logout-title">Jūs esat izrakstīts</h2>
                </div>

                <button
                    type="button"
                    class="pdc-feature-popup-close"
                    aria-label="Aizvērt"
                    title="Aizvērt"
                    data-pdc-auth-logout-close
                >
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="pdc-feature-popup-body">
                <p>Jūs esat izrakstīts citā pārlūka cilnē vai sesija ir beigusies. Lai turpinātu darbu, lūdzu, pierakstieties vēlreiz.</p>
            </div>

            <div class="pdc-feature-popup-foot">
                <x-filament::button tag="a" :href="url('/login')">
                    Pierakstīties
                </x-filament::button>

                <x-filament::button color="gray" data-pdc-auth-logout-close type="button">
                    Aizvērt
                </x-filament::button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            if (window.pdcAuthWatchStarted) {
                return;
            }

            window.pdcAuthWatchStarted = true;

            const popup = document.querySelector('[data-pdc-auth-logout]');
            const statusUrl = @json(route('auth.status'));
            let checking = false;
            let shown = false;

            function show() {
                if (shown || ! popup) {
                    return;
                }

                shown = true;
                popup.hidden = false;
                document.body.classList.add('pdc-feature-popup-lock');
            }

            function hide() {
                if (! popup) {
                    return;
                }

                popup.hidden = true;
                document.body.classList.remove('pdc-feature-popup-lock');
            }

            popup?.querySelectorAll('[data-pdc-auth-logout-close]').forEach((button) => {
                button.addEventListener('click', hide);
            });

            // Livewire pārvirza uz /login, ja tā pieprasījums saņem
            // autentifikācijas novirzīšanu vai 401/419. Kad sesija ir beigusies,
            // pārtveram šādu atbildi un parādām paziņojumu, nevis ļaujam lapai
            // automātiski aiziet uz pieslēgšanās lapu.
            const originalFetch = window.fetch.bind(window);

            window.fetch = function (input, init) {
                return originalFetch(input, init).then((response) => {
                    const status = response?.status;
                    const redirectedToLogin = !! response?.redirected
                        && /\/login(?:$|[?#])/.test(response.url || '');

                    if (status === 401 || status === 419 || redirectedToLogin) {
                        show();

                        return new Promise(() => {});
                    }

                    return response;
                });
            };

            async function checkAuth() {
                if (checking || shown) {
                    return;
                }

                checking = true;

                try {
                    const response = await originalFetch(statusUrl, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        cache: 'no-store',
                    });

                    if (response.status === 401 || response.status === 419) {
                        show();

                        return;
                    }

                    const data = await response.json().catch(() => null);

                    if (data && data.authenticated === false) {
                        show();
                    }
                } catch (error) {
                    // Network errors do not mean the session ended.
                } finally {
                    checking = false;
                }
            }

            setInterval(checkAuth, 30000);

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    checkAuth();
                }
            });

            window.addEventListener('focus', checkAuth);
        })();
    </script>
@endauth
