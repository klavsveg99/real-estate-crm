{{--
    Vienota svinību animācija (konfeti + īss uznirstošs teksts).
    Klausās gan veco `pdc-property-sold`, gan jauno `pdc-celebration` notikumu.
    Animācija ir īsa, to var aizvērt ar klikšķi un tā respektē samazināto kustību.
--}}
@if (! auth()->user()?->isPhoto())
    <div
        data-pdc-celebration
        x-data="soldCelebration"
        x-on:pdc-celebration.window="celebrate($event.detail)"
        x-on:pdc-property-sold.window="celebrate({ type: 'sold' })"
        x-cloak
    >
        <template x-if="open">
            <div class="pdc-sold-overlay" role="button" tabindex="0" aria-label="Aizvērt svinību animāciju" x-on:click="close()" x-on:keydown.enter="close()" x-on:keydown.space.prevent="close()">
                <canvas x-ref="canvas" class="pdc-sold-canvas" aria-hidden="true"></canvas>
                <div class="pdc-sold-card" x-bind:class="{ 'pdc-sold-card--gold': (variant === 'tier' && tier === 'gold') || variant === 'record', 'pdc-sold-card--silver': variant === 'tier' && tier !== 'gold', 'pdc-sold-card--sold': variant === 'sold' || variant === 'deal' }">
                    <div class="pdc-sold-emoji" aria-hidden="true" x-text="emoji()"></div>
                    <div class="pdc-sold-title" x-text="title"></div>
                    <div class="pdc-sold-subtitle" x-text="subtitle"></div>
                </div>
            </div>
        </template>
    </div>

    <style>
        .pdc-sold-overlay {
            position: fixed;
            inset: 0;
            z-index: 2147483646;
            pointer-events: auto;
            overflow: hidden;
            cursor: pointer;
        }

        .pdc-sold-canvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }

        .pdc-sold-card {
            position: absolute;
            top: 10vh;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.25rem;
            max-width: calc(100vw - 2rem);
            padding: 1.1rem 1.75rem;
            border-radius: 1rem;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.22);
            text-align: center;
            animation: pdc-sold-pop 0.42s cubic-bezier(0.22, 1.2, 0.36, 1) both;
            pointer-events: none;
        }

        .pdc-sold-card--gold {
            border-color: #d4af37;
            background: #fffdf5;
        }

        .pdc-sold-card--silver {
            border-color: #b8c0c8;
            background: #f8fafc;
        }

        .pdc-sold-card--sold {
            border-color: #bfd6d3;
        }

        .pdc-sold-emoji {
            font-size: 2.5rem;
            line-height: 1;
        }

        .pdc-sold-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #285854;
            line-height: 1.25;
        }

        .pdc-sold-subtitle {
            font-size: 0.86rem;
            font-weight: 500;
            color: #4b5563;
            line-height: 1.35;
        }

        .dark .pdc-sold-card {
            background: #111827;
            border-color: #27303a;
        }

        .dark .pdc-sold-card--gold {
            background: #1e1a0f;
            border-color: #8a6d1f;
        }

        .dark .pdc-sold-card--silver {
            background: #161d25;
            border-color: #6b7785;
        }

        .dark .pdc-sold-title {
            color: #98bcb8;
        }

        .dark .pdc-sold-card--gold .pdc-sold-title {
            color: #f1d77a;
        }

        .dark .pdc-sold-subtitle {
            color: #9ca3af;
        }

        @keyframes pdc-sold-pop {
            0% { opacity: 0; transform: translateX(-50%) translateY(-12px) scale(0.92); }
            100% { opacity: 1; transform: translateX(-50%) translateY(0) scale(1); }
        }

        @media (prefers-reduced-motion: reduce) {
            .pdc-sold-card { animation: none; }
        }
    </style>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('soldCelebration', () => ({
                open: false,
                title: '',
                subtitle: '',
                variant: 'sold',
                tier: '',
                timer: null,
                celebrate(detail) {
                    const data = detail || {};
                    this.variant = data.type || 'sold';
                    this.tier = data.tier || '';
                    this.title = data.title || this.defaultTitle(this.variant);
                    this.subtitle = data.subtitle || this.defaultSubtitle(this.variant);
                    this.open = true;
                    this.$nextTick(() => this.confetti());
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => this.close(), 2000);
                },
                close() {
                    this.open = false;
                    clearTimeout(this.timer);
                    this.timer = null;
                    const canvas = this.$refs.canvas;
                    if (canvas) {
                        const ctx = canvas.getContext('2d');
                        if (ctx) ctx.clearRect(0, 0, canvas.width, canvas.height);
                    }
                },
                defaultTitle(type) {
                    if (type === 'partnership') return 'Apsveicam! Jauna sadarbība';
                    if (type === 'deal') return 'Apsveicam ar darījumu!';
                    if (type === 'tier') return 'Sasniegts jauns līmenis';
                    if (type === 'record') return 'Jauns personīgais rekords!';
                    return 'Īpašums pārdots';
                },
                defaultSubtitle(type) {
                    if (type === 'partnership') return 'Jauna sadarbība reģistrēta.';
                    if (type === 'deal') return 'Darījums veiksmīgi reģistrēts.';
                    if (type === 'tier') return 'Nākamajā mēnesī tava komisijas daļa palielinās.';
                    if (type === 'record') return 'Tu pārspēji savu iepriekšējo rekordu.';
                    return 'Apsveicam! Darījums veiksmīgi reģistrēts.';
                },
                emoji() {
                    if (this.variant === 'tier') {
                        const level = (this.tier || this.title || '').toLowerCase();
                        if (level.includes('gold') || level.includes('zelta')) return '🥇';
                        if (level.includes('silver') || level.includes('sudraba')) return '🥈';
                        return '🏅';
                    }
                    if (this.variant === 'record') return '🏆';
                    if (this.variant === 'partnership') return '🥉';
                    if (this.variant === 'deal' || this.variant === 'sold') return '🥇';
                    return '🎉';
                },
                confetti() {
                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                    const canvas = this.$refs.canvas;
                    if (! canvas) return;
                    const ctx = canvas.getContext('2d');
                    const dpr = window.devicePixelRatio || 1;
                    const W = window.innerWidth;
                    const H = window.innerHeight;
                    canvas.width = W * dpr;
                    canvas.height = H * dpr;
                    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

                    const colors = ['#285854', '#0f7d60', '#d4af37', '#f5efe0', '#4a7f78'];
                    const count = this.variant === 'tier' || this.variant === 'record'
                        ? (W < 640 ? 110 : 190)
                        : (W < 640 ? 70 : 130);
                    const particles = [];
                    for (let i = 0; i < count; i++) {
                        particles.push({
                            x: Math.random() * W,
                            y: -20 - Math.random() * H * 0.55,
                            w: 6 + Math.random() * 6,
                            h: 8 + Math.random() * 9,
                            vx: -1.2 + Math.random() * 2.4,
                            vy: 2 + Math.random() * 3.2,
                            rot: Math.random() * Math.PI,
                            vr: -0.12 + Math.random() * 0.24,
                            color: colors[(Math.random() * colors.length) | 0],
                        });
                    }

                    const duration = 1900;
                    const start = performance.now();
                    const draw = (now) => {
                        const t = now - start;
                        ctx.clearRect(0, 0, W, H);
                        ctx.globalAlpha = Math.max(0, 1 - t / duration);
                        for (const p of particles) {
                            p.x += p.vx;
                            p.y += p.vy;
                            p.vy += 0.03;
                            p.rot += p.vr;
                            ctx.save();
                            ctx.translate(p.x, p.y);
                            ctx.rotate(p.rot);
                            ctx.fillStyle = p.color;
                            ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
                            ctx.restore();
                        }
                        ctx.globalAlpha = 1;
                        if (t < duration && this.open) {
                            requestAnimationFrame(draw);
                        } else {
                            ctx.clearRect(0, 0, W, H);
                        }
                    };
                    requestAnimationFrame(draw);
                },
            }));
        });
    </script>
@endif
