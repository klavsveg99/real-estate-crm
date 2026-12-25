<x-filament-panels::page>
    <style>
        .pdc-client-sent {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            white-space: nowrap;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--pdc-primary, #285854);
            background: #f1f6f5;
            border: 1px solid #bfd6d3;
            border-radius: 0.5rem;
            padding: 0.4rem 0.65rem;
        }
        .pdc-client-sent svg { width: 0.9rem; height: 0.9rem; flex: none; }
        .dark .pdc-client-sent { background: rgba(40, 88, 84, 0.28); border-color: rgba(108, 157, 151, 0.45); color: #98bcb8; }
        /* Nosūtīts-pill ļauj nosūtīt vēlreiz ar vienu klikšķi. */
        .pdc-client-sent--clickable { cursor: pointer; font-family: inherit; }
        .pdc-client-sent--clickable:hover { background: #e6efee; border-color: #a8c7c3; }
        .dark .pdc-client-sent--clickable:hover { background: rgba(40, 88, 84, 0.42); border-color: rgba(108, 157, 151, 0.62); }
    </style>

    <x-filament::section heading="Pamatdati">
        <div class="grid gap-3 grid-cols-1 md:grid-cols-2">
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Nosaukums</dt>
                <dd class="mt-1 text-base font-semibold text-gray-900 dark:text-white">{{ $record->title ?: '-' }}</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Statuss</dt>
                <dd class="mt-1">
                    <x-filament::badge :color="$record->status_color ?? 'gray'" class="text-sm">
                        {{ $record->status_label ?? $record->status }}
                    </x-filament::badge>
                </dd>
            </div>
        </div>

        <div class="mt-6 grid gap-3 grid-cols-1 md:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Izveidots</dt>
                <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ $record->created_at->format('d.m.Y H:i') }}</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Atjaunināts</dt>
                <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ $record->updated_at->format('d.m.Y H:i') }}</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Pārdošanas sākums</dt>
                <dd class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">{{ $record->sale_started_at?->format('d.m.Y') ?? '-' }}</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Sadarbības līguma periods</dt>
                <dd class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">{{ $record->partnership_label }}</dd>
            </div>
        </div>

        <div class="mt-6 grid gap-3 grid-cols-1 md:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Kategorija</dt>
                <dd class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">{{ $record->category ?: '-' }}</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Cena</dt>
                <dd class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">{{ $record->price_display ?: '-' }}</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Atbildīgais</dt>
                <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ $record->owner?->name ?: '-' }}</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Slug</dt>
                <dd class="mt-1 text-sm text-gray-900 dark:text-white font-mono break-all">{{ $record->slug ?: '-' }}</dd>
            </div>
        </div>

        @if($record->status === 'sold')
            <div class="mt-6 grid gap-3 grid-cols-1 md:grid-cols-3">
                <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Gala cena (pārdots)</dt>
                    <dd class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">{{ $record->final_price_eur ? number_format((float) $record->final_price_eur, 2, ',', ' ') . ' €' : '-' }}</dd>
                </div>
                <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Komisija kopā</dt>
                    <dd class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">{{ $record->commission_eur ? number_format((float) $record->commission_eur, 2, ',', ' ') . ' €' : '-' }}</dd>
                </div>
                <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Komisija %</dt>
                    <dd class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">
                        @if($record->commission_percent !== null)
                            {{ number_format($record->commission_percent, 2, ',', ' ') }} %
                        @else
                            -
                        @endif
                    </dd>
                </div>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section heading="Īpašuma dati">
        <div class="grid gap-3 grid-cols-1 md:grid-cols-2 lg:grid-cols-5">
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Istabas</dt>
                <dd class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">{{ $record->beds ?: '-' }}</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Vannas istabas</dt>
                <dd class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">{{ $record->baths ?: '-' }}</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Platība (m²)</dt>
                <dd class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">{{ $record->size_m2 ?: '-' }}</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Zemes platība (m²)</dt>
                <dd class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">{{ $record->land_m2 ?: '-' }}</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14] md:col-span-2">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Kadastra nr.</dt>
                <dd class="mt-1 text-sm font-mono text-gray-900 dark:text-white">{{ $record->kadastra_nr ?: '-' }}</dd>
            </div>
        </div>
    </x-filament::section>

    <x-filament::section heading="Atrašanās vieta">
        <div class="grid gap-3 grid-cols-1 md:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Pilsēta/rajons</dt>
                <dd class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">{{ $record->city ?: '-' }}</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Adrese</dt>
                <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ $record->address ?: '-' }}</dd>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Koordinātes</dt>
                <dd class="mt-1 text-sm font-mono text-gray-900 dark:text-white">
                    {{ $record->lat && $record->lng ? "{$record->lat}, {$record->lng}" : '-' }}
                </dd>
            </div>
        </div>
        @if($record->lat && $record->lng)
            <div class="mt-6 rounded-xl overflow-hidden border border-gray-200 dark:border-[#27303a] shadow-sm" style="height: 220px;">
                <iframe width="100%" height="100%" frameborder="0" style="border:0" src="https://maps.google.com/maps?q={{ $record->lat }},{{ $record->lng }}&z=15&output=embed" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section heading="Apraksts">
        {{-- fi-prose is the class Filament's RichEditor puts on the edit form's
             content area, so the description renders with the same typography
             and block spacing here as in the WYSIWYG. The font size matches
             the editor's ProseMirror base size (fi-prose itself is 14px). --}}
        <div class="fi-prose" style="font-size: 1rem;">
            {!! $record->description ?: '<span class="text-gray-400">Nav apraksta.</span>' !!}
        </div>
    </x-filament::section>

    @php
        $galleryAttachments = $record->attachments->where('collection', 'gallery')->sortBy('sort_order')->values();
    @endphp

    <x-filament::section heading="Galerija">
        @if ($galleryAttachments->isNotEmpty())
            @php
                $galleryJson = $galleryAttachments->map(fn($a)=>["url"=>$a->cacheBustedUrl(),"name"=>$a->original_name])->values()->toJson();
                $galleryUid = "view-gallery-".$record->id;
                $galleryZipUrl = route('properties.gallery.download', ['propertySlug' => $record->slug ?? $record->getKey()]);
            @endphp
            <div style="display: flex; justify-content: flex-end; margin-bottom: 0.75rem;">
                <a href="{{ $galleryZipUrl }}"
                   class="fi-btn fi-size-sm fi-color fi-color-gray fi-outlined"
                   style="display: inline-flex; align-items: center; gap: 0.35rem; white-space: nowrap;">
                    <i class="fa-solid fa-download" style="font-size: 0.95rem;"></i>
                    <span>Lejupielādēt visus</span>
                </a>
            </div>
            <script type="application/json" id="{{ $galleryUid }}-data">{!! $galleryJson !!}</script>
            <div
                x-data="{
                    open: false,
                    index: 0,
                    items: [],
                    init(){ try{ this.items = JSON.parse(document.getElementById('{{ $galleryUid }}-data').textContent) || []; }catch(e){ this.items=[]; } },
                    get current() { return this.items[this.index] || null; },
                    show(i){ this.index=i; this.open=true; document.body.style.overflow='hidden'; },
                    close(){ this.open=false; document.body.style.overflow=''; },
                    prev(){ this.index = this.index>0 ? this.index-1 : this.items.length-1; },
                    next(){ this.index = this.index < this.items.length-1 ? this.index+1 : 0; },
                }"
                x-on:keydown.escape.window="if(open) close()"
                x-on:keydown.arrow-left.window="if(open) prev()"
                x-on:keydown.arrow-right.window="if(open) next()"
            >
                <div class="grid gap-3 grid-cols-2 md:grid-cols-3 lg:grid-cols-5">
                    @foreach ($galleryAttachments as $idx => $attachment)
                        <div class="pdc-view-thumb" style="position: relative; display: inline-block;">
                        <button
                            type="button"
                            x-on:click="show({{ $idx }})"
                            class="group relative block overflow-hidden rounded-xl border bg-gray-50 dark:bg-[#0b0f14] text-left transition-all duration-200 hover:shadow-lg hover:-translate-y-0.5 cursor-zoom-in {{ $idx === 0 ? 'border-[var(--pdc-primary)] ring-2 ring-[var(--pdc-primary)]/20' : 'border-gray-200 dark:border-[#27303a]' }}"
                            style="aspect-ratio: 16 / 9;"
                            title="Atvērt galerijā • {{ $attachment->original_name }}"
                        >
                            {{-- Grid shows the 400×300 thumb; the full-size image is
                                 only requested when the lightbox opens. --}}
                            <img src="{{ $attachment->thumbUrl() }}"
                                 alt="{{ $attachment->original_name }}"
                                 loading="lazy"
                                 decoding="async"
                                 width="400"
                                 height="300"
                                 style="width: 100%; height: 100%; object-fit: cover; pointer-events: none;">
                            @if($idx === 0)
                                <span class="pdc-thumb-main-badge" style="position:absolute; left:0.5rem; top:0.5rem; background:var(--pdc-primary); color:white; font-size:0.68rem; font-weight:700; padding:0.28rem 0.55rem; border-radius:0.4rem; letter-spacing:0.04em; box-shadow:0 2px 8px rgba(0,0,0,0.25); border:1px solid rgba(255,255,255,0.2); line-height:1;">GALVENĀ</span>
                            @endif
                            <div class="absolute inset-0 opacity-0 group-hover:opacity-100" style="background: linear-gradient(to top, rgba(0,0,0,0.55) 0%, transparent 45%); display:flex; align-items:flex-end; padding:0.5rem; transition:opacity 0.2s; pointer-events:none;">
                                <span style="background:var(--pdc-primary); color:white; font-size:0.72rem; font-weight:600; padding:0.22rem 0.5rem; border-radius:0.35rem; box-shadow:0 1px 4px rgba(0,0,0,0.25); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; display:block; max-width:100%;">{{ $attachment->original_name }}</span>
                            </div>
                        </button>
                        <a class="pdc-thumb-action" href="{{ $attachment->cacheBustedUrl() }}" download="{{ $attachment->original_name }}" title="Lejupielādēt" style="position: absolute; top: 0.5rem; right: 0.5rem; z-index: 10; display: inline-flex; align-items: center; justify-content: center; width: 1.7rem; height: 1.7rem; border-radius: 0.4rem; background: rgba(0,0,0,0.6); color: #fff; border: 1px solid rgba(255,255,255,0.25); text-decoration: none;">
                            <i class="fa-solid fa-download" style="font-size: 0.8rem;"></i>
                        </a>
                        </div>
                    @endforeach
                </div>

                <!-- Lightbox Gallery -->
                <template x-if="open">
                    <div x-transition.opacity
                        style="position:fixed; inset:0; z-index:2147483647; display:flex; align-items:center; justify-content:center; background:rgba(0,0,0,0.92); padding:1rem;"
                        x-on:click.self="close()"
                    >
                    <button type="button" x-on:click="close()" style="position:absolute; top:1rem; right:1rem; z-index:10; width:2.5rem; height:2.5rem; border-radius:9999px; background:rgba(255,255,255,0.12); color:white; border:1px solid rgba(255,255,255,0.2); display:inline-flex; align-items:center; justify-content:center; place-items:center; padding:0; line-height:0; cursor:pointer; backdrop-filter:blur(4px); box-sizing:border-box;">
                        <svg style="width:1.25rem;height:1.25rem; display:block; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                    <button type="button" x-show="items.length>1" x-on:click.stop="prev()" style="position:absolute; left:1rem; top:50%; transform:translateY(-50%); z-index:10; width:2.75rem; height:2.75rem; border-radius:9999px; background:rgba(255,255,255,0.12); color:white; border:1px solid rgba(255,255,255,0.2); display:inline-flex; align-items:center; justify-content:center; place-items:center; padding:0; line-height:0; cursor:pointer; backdrop-filter:blur(4px); box-sizing:border-box;">
                        <svg style="width:1.4rem;height:1.4rem; display:block; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <button type="button" x-show="items.length>1" x-on:click.stop="next()" style="position:absolute; right:1rem; top:50%; transform:translateY(-50%); z-index:10; width:2.75rem; height:2.75rem; border-radius:9999px; background:rgba(255,255,255,0.12); color:white; border:1px solid rgba(255,255,255,0.2); display:inline-flex; align-items:center; justify-content:center; place-items:center; padding:0; line-height:0; cursor:pointer; backdrop-filter:blur(4px); box-sizing:border-box;">
                        <svg style="width:1.4rem;height:1.4rem; display:block; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                    <div style="max-width:90vw; max-height:90vh; display:flex; flex-direction:column; align-items:center; gap:0.75rem;">
                        <img :src="current?.url" :alt="current?.name" style="max-width:90vw; max-height:78vh; object-fit:contain; border-radius:0.5rem; box-shadow:0 8px 32px rgba(0,0,0,0.5);"/>
                        <div style="display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap; justify-content:center; max-width: calc(100vw - 8rem);">
                            <span style="background:var(--pdc-primary); color:white; font-size:0.78rem; font-weight:600; padding:0.3rem 0.7rem; border-radius:9999px;" x-text="(index+1)+' / '+items.length"></span>
                            <span style="background:var(--pdc-primary); color:white; font-size:0.78rem; font-weight:600; padding:0.3rem 0.7rem; border-radius:0.5rem; max-width:60vw; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" x-text="current?.name"></span>
                            {{-- Thumbnail download action is hover-only, so the lightbox
                                 carries it for touch screens. --}}
                            <a x-bind:href="current?.url" x-bind:download="current?.name" target="_blank"
                               title="Lejupielādēt"
                               style="display:inline-flex; align-items:center; gap:0.3rem; color:white; font-size:0.8rem; font-weight:600; padding:0.3rem 0.7rem; border-radius:9999px; background:var(--pdc-primary); text-decoration:none; border:1px solid rgba(255,255,255,0.3);">
                                <i class="fa-solid fa-download" style="font-size:0.85rem;"></i>
                                <span>Lejupielādēt</span>
                            </a>
                            <span x-show="index===0" style="background:var(--pdc-primary); color:white; font-size:0.7rem; font-weight:700; padding:0.3rem 0.6rem; border-radius:0.4rem; letter-spacing:0.04em;">GALVENĀ</span>
                        </div>
                    </div>
                    </div>
                </template>
            </div>
        @else
            <div class="pdc-empty-state">
                <div class="pdc-empty-state-inner">
                    <i class="fa-solid fa-image" aria-hidden="true"></i>
                    <span>Galerijas foto nav</span>
                </div>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section heading="Pielikumi">
        {{ $this->form }}
    </x-filament::section>

    @php
        // Offer recipients on the view page: only clients marked "Interesents".
        $interestedForOffer = $record->clients->where('pivot.relation', 'interested')->values();
        $offerItems = $interestedForOffer->map(fn ($client): array => [
            'id' => $client->id,
            'label' => $client->name,
            'email' => (string) ($client->email ?? ''),
            'readonly' => false,
        ])->all();
    @endphp

    <x-filament::section heading="Saistītie klienti">
        @if (! auth()->user()?->isPhoto() && $interestedForOffer->isNotEmpty())
            <x-slot:afterHeader>
                <button
                    type="button"
                    data-offer-url="{{ route('properties.offers.send', ['propertySlug' => $record->slug ?? $record->getKey()]) }}"
                    data-offer-items="{{ json_encode($offerItems) }}"
                    x-on:click="window.dispatchEvent(new CustomEvent('pdc-open-offer-email', { detail: { title: 'Nosūtīt piedāvājumu interesentiem', url: $el.dataset.offerUrl, items: JSON.parse($el.dataset.offerItems) } }))"
                    class="fi-btn fi-size-sm fi-color fi-color-primary"
                    style="cursor: pointer; display: inline-flex; flex-direction: row; flex-wrap: nowrap; align-items: center; gap: 0.35rem; white-space: nowrap;"
                >
                    <svg style="width: 1rem; height: 1rem;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>
                    </svg>
                    <span>Nosūtīt piedāvājumu</span>
                </button>
            </x-slot:afterHeader>
        @endif
        @if ($record->clients->isNotEmpty())
            <div class="flex flex-col gap-4">
                @foreach ($record->clients as $client)
                    <div class="pdc-client-card">
                        <a href="{{ \App\Filament\Admin\Resources\ClientResource::getUrl('view', ['record' => $client]) }}"
                           class="pdc-client-main">
                            <div class="pdc-client-avatar">{{ strtoupper(mb_substr($client->name, 0, 1)) }}</div>
                            <div class="pdc-client-info">
                                <p class="pdc-client-name">{{ $client->name }}</p>
                                <p class="pdc-client-contact">{{ implode(' - ', array_filter([\App\Support\PhoneFormat::display($client->phone ?? null), $client->email])) ?: '-' }}</p>
                                <x-filament::badge color="gray" class="pdc-client-badge">
                                    {{ $client->pivot->relation_label ?: ucfirst($client->pivot->relation) }}
                                </x-filament::badge>
                            </div>
                        </a>
                        @php
                            $sentAt = $record->clientEmailSentAt($client->id);
                            $offerSentAt = \App\Models\EmailLog::lastPropertyOffer($record->id, $client->id)?->created_at;
                            $canSend = $client->email && ! auth()->user()?->isPhoto() && $record->status === 'sold';
                            $lastEmailData = $sentAt
                                ? \App\Models\EmailLog::lastClientThanks($record->id, $client->id)?->preview()
                                : null;
                        @endphp
                        @if ($offerSentAt)
                            <span class="pdc-client-sent" title="Piedāvājums nosūtīts {{ $offerSentAt->format('d.m.Y H:i') }}">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/></svg>
                                <span>{{ $offerSentAt->format('d.m.Y') }}</span>
                            </span>
                        @endif
                        @if ($sentAt && $canSend)
                            {{-- Jau nosūtīts, bet klikšķis atver to pašu modāli, lai var nosūtīt vēlreiz. --}}
                            <button
                                type="button"
                                data-client-id="{{ $client->id }}"
                                data-client-name="{{ $client->name }}"
                                data-client-email="{{ $client->email }}"
                                data-send-url="{{ route('properties.clients.send-email', ['propertySlug' => $record->slug ?? $record->getKey(), 'client' => $client->id]) }}"
                                data-last-email="{{ json_encode($lastEmailData) }}"
                                x-on:click="window.dispatchEvent(new CustomEvent('pdc-open-client-email', { detail: { id: Number($el.dataset.clientId), name: $el.dataset.clientName, email: $el.dataset.clientEmail, url: $el.dataset.sendUrl, resend: true, lastEmail: JSON.parse($el.dataset.lastEmail || 'null') } }))"
                                class="pdc-client-sent pdc-client-sent--clickable"
                                title="Nosūtīts {{ $sentAt->format('d.m.Y') }} - nospied, lai nosūtītu vēlreiz"
                            >
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>Nosūtīts</span>
                            </button>
                        @elseif ($sentAt)
                            <span class="pdc-client-sent" title="Nosūtīts {{ $sentAt->format('d.m.Y') }}">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>Nosūtīts</span>
                            </span>
                        @elseif ($canSend)
                            <button
                                type="button"
                                data-client-id="{{ $client->id }}"
                                data-client-name="{{ $client->name }}"
                                data-client-email="{{ $client->email }}"
                                data-send-url="{{ route('properties.clients.send-email', ['propertySlug' => $record->slug ?? $record->getKey(), 'client' => $client->id]) }}"
                                x-on:click="window.dispatchEvent(new CustomEvent('pdc-open-client-email', { detail: { id: Number($el.dataset.clientId), name: $el.dataset.clientName, email: $el.dataset.clientEmail, url: $el.dataset.sendUrl } }))"
                                class="fi-btn fi-size-sm fi-color fi-color-primary pdc-client-send"
                                style="display: inline-flex; flex-direction: row; flex-wrap: nowrap; align-items: center; gap: 0.35rem; white-space: nowrap;"
                                title="Nosūtīt e-pastu"
                            >
                                <svg style="width: 0.9rem; height: 0.9rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>
                                <span>Nosūtīt</span>
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="pdc-empty-state">
                <div class="pdc-empty-state-inner">
                    <i class="fa-solid fa-users" aria-hidden="true"></i>
                    <span>Nav saistītu klientu.</span>
                </div>
            </div>
        @endif
    </x-filament::section>

    @if (! auth()->user()?->isPhoto() && $record->status === 'published')
        @php
            $buyerMatches = app(\App\Services\Buyers\BuyerMatcher::class)->matchesForProperty($record);
            $buyerOfferMap = $record->buyerOffers()->get()->keyBy('client_id');
            $propertySlug = $record->slug ?? $record->getKey();
            $buyerBodyHtml = '<p>Sveiki,</p>'
                .'<p>piedāvājam Jums atbilstošu īpašumu: <a href="'.e($record->public_url).'">'.e($record->title).'</a></p>'
                .'<p><strong>'.e($record->price_display).'</strong>'.($record->city ? ' · '.e($record->city) : '').'</p>'
                .'<p>Vairāk informācijas: <a href="'.e($record->public_url).'">'.e($record->public_url).'</a></p>'
                .'<p>Ja interesē, lūdzu, atbildiet uz šo e-pastu vai sazinieties ar mums.</p>'
                .'<p>Ar cieņu,<br>'.e((string) config('app.name', 'Real Estate CRM')).'</p>';
            $buyerOfferBase = [
                'url' => route('properties.offers.send', ['propertySlug' => $propertySlug]),
                'subject' => 'Piedāvājums: '.$record->title,
                'body' => $buyerBodyHtml,
                'uploadUrl' => route('properties.attachments.upload', ['propertySlug' => $propertySlug]),
                'marketingUrl' => route('properties.marketing', ['propertySlug' => $propertySlug]).'?embed=1',
                'pdfFilename' => ($record->slug ?: 'ipasums').'-piedavajums.pdf',
            ];
            $allBuyerItems = $buyerMatches->map(fn (array $match): array => [
                'id' => $match['client']->id,
                'label' => $match['client']->name,
                'email' => (string) ($match['client']->email ?? ''),
                'readonly' => false,
            ])->filter(fn (array $item): bool => $item['email'] !== '')->values()->all();
        @endphp
        <x-filament::section heading="Potenciālie pircēji">
            @if ($allBuyerItems !== [])
                <x-slot:afterHeader>
                    <button
                        type="button"
                        data-offer-detail="{{ json_encode($buyerOfferBase + ['title' => 'Nosūtīt piedāvājumu potenciālajiem pircējiem', 'items' => $allBuyerItems], JSON_UNESCAPED_UNICODE) }}"
                        x-on:click='window.dispatchEvent(new CustomEvent("pdc-open-offer-email", { detail: JSON.parse($el.dataset.offerDetail) }))'
                        class="fi-btn fi-size-sm fi-color fi-color-primary"
                        style="cursor: pointer; display: inline-flex; flex-direction: row; flex-wrap: nowrap; align-items: center; gap: 0.35rem; white-space: nowrap;"
                    >
                        <svg style="width: 1rem; height: 1rem;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>
                        </svg>
                        <span>Nosūtīt piedāvājumu</span>
                    </button>
                </x-slot:afterHeader>
            @endif

            @if ($buyerMatches->isEmpty())
                <div class="pdc-empty-state">
                    <div class="pdc-empty-state-inner">
                        <i class="fa-solid fa-user-group" aria-hidden="true"></i>
                        <span>Nav atbilstošu pircēju.</span>
                    </div>
                </div>
            @else
                <div style="display: flex; flex-direction: column; gap: 0.6rem;">
                    @foreach ($buyerMatches as $match)
                        @php
                            /** @var \App\Models\Client $buyer */
                            $buyer = $match['client'];
                            $offer = $match['offer'];
                            $over = $match['over_budget_percent'];
                            $canViewBuyer = (auth()->user()?->can('manage') ?? false) || (int) $buyer->owner_user_id === (int) auth()->id();
                            $buyerDetail = $buyerOfferBase + [
                                'title' => 'Nosūtīt piedāvājumu: '.$buyer->name,
                                'items' => [[
                                    'id' => $buyer->id,
                                    'label' => $buyer->name,
                                    'email' => (string) ($buyer->email ?? ''),
                                    'readonly' => false,
                                ]],
                            ];
                        @endphp
                        <div style="border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 0.85rem 0.95rem; background: #fff;">
                            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.65rem;">
                                <div style="min-width: 0;">
                                    @if ($canViewBuyer)
                                        <a href="{{ \App\Filament\Admin\Resources\ClientResource::getUrl('view', ['record' => $buyer]) }}" style="font-size: 0.9rem; font-weight: 700; color: inherit; text-decoration: none;">
                                            {{ $buyer->name }}
                                        </a>
                                    @else
                                        <span style="font-size: 0.9rem; font-weight: 700;">{{ $buyer->name }}</span>
                                    @endif
                                    <div style="margin-top: 0.25rem; display: flex; flex-wrap: wrap; gap: 0.35rem 0.85rem; font-size: 0.78rem; color: #4b5563;">
                                        @if ($buyer->phone)
                                            <a href="tel:{{ preg_replace('/\s+/', '', $buyer->phone) }}" style="color: inherit;">{{ \App\Support\PhoneFormat::display($buyer->phone) }}</a>
                                        @endif
                                        @if ($buyer->email)
                                            <a href="mailto:{{ $buyer->email }}" style="color: inherit;">{{ $buyer->email }}</a>
                                        @endif
                                        @if ($buyer->buyer_budget_max)
                                            <span>Budžets līdz {{ number_format((float) $buyer->buyer_budget_max, 0, ',', ' ') }} €</span>
                                        @endif
                                        @if ($buyer->owner)
                                            <span>Aģents: {{ $buyer->owner->name }}</span>
                                        @endif
                                    </div>
                                    @if ($over !== null)
                                        <div style="margin-top: 0.4rem;">
                                            <x-filament::badge color="warning">+{{ rtrim(rtrim(number_format((float) $over, 1, ',', ''), '0'), ',') }}% virs budžeta</x-filament::badge>
                                        </div>
                                    @endif
                                    @if ($offer?->sent_at)
                                        <div style="margin-top: 0.35rem; font-size: 0.75rem; color: #285854;">
                                            Nosūtīts {{ $offer->sent_at->format('d.m.Y H:i') }}@if ($offer->sent_count > 1) ({{ $offer->sent_count }}×)@endif
                                            @if ($offer?->response_label)
                                                · Atbilde: {{ $offer->response_label }}
                                            @endif
                                        </div>
                                    @endif
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                                    @if ($buyer->email)
                                        <button
                                            type="button"
                                            data-offer-detail="{{ json_encode($buyerDetail, JSON_UNESCAPED_UNICODE) }}"
                                            x-on:click='window.dispatchEvent(new CustomEvent("pdc-open-offer-email", { detail: JSON.parse($el.dataset.offerDetail) }))'
                                            style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.4rem 0.7rem; border-radius: 0.5rem; border: 1px solid #285854; background: #285854; color: #fff; cursor: pointer; font-size: 0.78rem; font-weight: 600; white-space: nowrap;"
                                        >
                                            Nosūtīt pircējam
                                        </button>
                                    @endif
                                    <select
                                        wire:change="setBuyerResponse({{ $buyer->id }}, $event.target.value)"
                                        style="border: 1px solid #d1d9d7; border-radius: 0.5rem; padding: 0.38rem 0.5rem; font-size: 0.78rem; background: #fff; color: #374151;"
                                    >
                                        <option value="" @selected(! $offer?->response_status)>Atbilde</option>
                                        @foreach (\App\Models\BuyerPropertyOffer::RESPONSES as $value => $label)
                                            <option value="{{ $value }}" @selected($offer?->response_status === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-filament::section>
    @endif

    @if ($record->lawyerRequests->isNotEmpty())
        <x-filament::section heading="Jurista pieprasījumi">
            <div class="flex flex-col gap-3">
                @foreach ($record->lawyerRequests as $lawyerRequest)
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-[#27303a] dark:bg-[#0b0f14]">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-filament::badge color="gray">{{ $lawyerRequest->document_label }}</x-filament::badge>
                            <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $lawyerRequest->subject }}</span>
                        </div>
                        <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                            <span>{{ $lawyerRequest->sent_at?->format('d.m.Y H:i') ?? $lawyerRequest->created_at?->format('d.m.Y H:i') }}</span>
                            <span>Jurists: {{ $lawyerRequest->jurist?->name ?? '-' }} ({{ $lawyerRequest->recipient_email }})</span>
                            <span>Nosūtīja: {{ $lawyerRequest->sentBy?->name ?? '-' }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    @endif

    @include('filament.partials.property-client-email-popup')
</x-filament-panels::page>
