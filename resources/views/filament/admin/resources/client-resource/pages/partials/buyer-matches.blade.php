@php
    /** @var \App\Models\Client $record */
    $buyerMatches = app(\App\Services\Buyers\BuyerMatcher::class)->matchesForClient($record);
    $canOffer = ! auth()->user()?->isPhoto();
@endphp

@if ($record->hasBuyerPreferences())
    <x-filament::section heading="Atbilstošie objekti">
        @if (! $record->isActiveBuyer())
            <p style="font-size: 0.875rem; color: #6b7280; margin: 0;">Automātiskā atbilstības meklēšana darbojas tikai pircējiem ar statusu "Aktīvs".</p>
        @elseif ($buyerMatches->isEmpty())
            <div class="pdc-empty-state">
                <div class="pdc-empty-state-inner">
                    <i class="fa-solid fa-house" aria-hidden="true"></i>
                    <span>Nav atbilstošu objektu.</span>
                </div>
            </div>
        @else
            <div style="display: flex; flex-direction: column; gap: 0.6rem;">
                @foreach ($buyerMatches as $match)
                    @php
                        /** @var \App\Models\CrmProperty $property */
                        $property = $match['property'];
                        $offer = $match['offer'];
                        $over = $match['over_budget_percent'];
                        $propertySlug = $property->slug ?? $property->getKey();
                        $canViewProperty = (auth()->user()?->can('manage') ?? false)
                            || (int) $property->owner_user_id === (int) auth()->id();
                        $canSendOffer = (auth()->user()?->can('manage') ?? false)
                            || $canViewProperty
                            || (int) $record->owner_user_id === (int) auth()->id();
                        $bodyHtml = '<p>Sveiki,</p>'
                            .'<p>piedāvājam Jums atbilstošu īpašumu: <a href="'.e($property->public_url).'">'.e($property->title).'</a></p>'
                            .'<p><strong>'.e($property->price_display).'</strong>'.($property->city ? ' · '.e($property->city) : '').'</p>'
                            .'<p>Vairāk informācijas: <a href="'.e($property->public_url).'">'.e($property->public_url).'</a></p>'
                            .'<p>Ja interesē, lūdzu, atbildiet uz šo e-pastu vai sazinieties ar mums.</p>'
                            .'<p>Ar cieņu,<br>'.e((string) config('app.name', 'Real Estate CRM')).'</p>';
                        $offerDetail = [
                            'title' => 'Nosūtīt piedāvājumu: '.$property->title,
                            'url' => route('properties.offers.send', ['propertySlug' => $propertySlug]),
                            'items' => [[
                                'id' => $record->id,
                                'label' => $record->name,
                                'email' => (string) ($record->email ?? ''),
                                'readonly' => false,
                            ]],
                            'subject' => 'Piedāvājums: '.$property->title,
                            'body' => $bodyHtml,
                            'uploadUrl' => route('clients.attachments.upload', ['clientSlug' => $record->slug ?? $record->id]),
                            'marketingUrl' => route('properties.marketing', ['propertySlug' => $propertySlug]).'?embed=1',
                            'pdfFilename' => ($property->slug ?: 'ipasums').'-piedavajums.pdf',
                        ];
                    @endphp
                    <div style="border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 0.85rem 0.95rem; background: #fff;">
                        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.65rem;">
                            <div style="min-width: 0;">
                                @if ($canViewProperty)
                                    <a href="{{ \App\Filament\Admin\Resources\CrmPropertyResource::getUrl('view', ['record' => $property]) }}" style="font-size: 0.9rem; font-weight: 700; color: inherit; text-decoration: none;">
                                        {{ $property->title }}
                                    </a>
                                @else
                                    <span style="font-size: 0.9rem; font-weight: 700;">{{ $property->title }}</span>
                                @endif
                                <div style="margin-top: 0.25rem; display: flex; flex-wrap: wrap; gap: 0.35rem 0.85rem; font-size: 0.78rem; color: #4b5563;">
                                    <span>{{ $property->price_display }}</span>
                                    @if ($property->city)
                                        <span>{{ $property->city }}</span>
                                    @endif
                                    <span>{{ $property->category ?: '-' }}</span>
                                    @if ($property->owner)
                                        <span>Aģents: {{ $property->owner->name }}</span>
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
                                    </div>
                                @endif
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                                @if ($record->email && $canOffer && $canSendOffer)
                                    <button
                                        type="button"
                                        data-offer-detail="{{ json_encode($offerDetail, JSON_UNESCAPED_UNICODE) }}"
                                        x-on:click='window.dispatchEvent(new CustomEvent("pdc-open-offer-email", { detail: JSON.parse($el.dataset.offerDetail) }))'
                                        style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.4rem 0.7rem; border-radius: 0.5rem; border: 1px solid #285854; background: #285854; color: #fff; cursor: pointer; font-size: 0.78rem; font-weight: 600; white-space: nowrap;"
                                    >
                                        Nosūtīt pircējam
                                    </button>
                                @endif
                                <select
                                    wire:change="setBuyerResponse({{ $property->id }}, $event.target.value)"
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
