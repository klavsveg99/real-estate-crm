<?php

declare(strict_types=1);

namespace App\Services\Notices;

use App\Filament\Admin\Resources\ClientResource;
use App\Filament\Admin\Resources\CrmPropertyResource;
use App\Filament\Admin\Resources\WpformEntryResource;
use App\Models\Client;
use App\Models\CrmProperty;
use App\Models\KnowledgeComment;
use App\Models\NotificationDismissal;
use App\Models\User;
use App\Models\WpformEntry;
use App\Services\Buyers\BuyerMatcher;
use App\Support\PhoneFormat;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Vienots aizveramo paziņojumu avots. Tos rāda gan "Šodien jāizdara"
 * widgetā, gan augšējā labā stūra paziņojumos; aizvēršana tiek glabāta
 * notification_dismissals tabulā, tāpēc abas vietas vienmēr sakrīt.
 *
 * Paziņojumu veidi:
 *  - follow_up: līdi, kuriem pienācis norādītais saziņas datums (atbildīgajam
 *    aģentam). Paliek redzams katru dienu, līdz to aizver;
 *  - lead: klienti ar statusu "Līds" bez norādīta saziņas datuma
 *    (atbildīgajam aģentam), atgriežas katru dienu;
 *  - stale_property: aktīvi īpašumi, kuru cena/statuss nav mainīti 45 dienas.
 *  - knowledge_comment: jauni komentāri zināšanu materiāliem un kursiem
 *    (administratoriem). Pēc aizvēršanas atgriežas tikai ar jaunu komentāru.
 *
 * Klientu dzimšanas dienu apsveikumus tagad sūta automātiski (pdc:send-greetings),
 * tāpēc tie vairs nav manuāli aizverami paziņojumi.
 */
class NoticeCenter
{
    public const LEAD_KEY_PREFIX = 'lead:';

    public const FOLLOW_UP_KEY_PREFIX = 'follow_up:';

    public const STALE_KEY_PREFIX = 'stale_property:';

    public const FORM_KEY_PREFIX = 'wpform:';

    public const BUYER_MATCH_PROPERTY_PREFIX = 'buyer_match_property:';

    public const BUYER_MATCH_CLIENT_PREFIX = 'buyer_match_client:';

    /** @return array<int, array<string, mixed>> */
    public function forUser(User $user): array
    {
        // Students redz tikai zināšanu bāzi - CRM paziņojumi viņu neskar.
        if ($user->isStudent()) {
            return [];
        }

        $dismissals = NotificationDismissal::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('key');

        return array_values(array_merge(
            $this->followUpNotices($user, $dismissals),
            $this->leadNotices($user, $dismissals),
            $this->stalePropertyNotices($user, $dismissals),
            $this->formSubmissionNotices($user, $dismissals),
            $this->knowledgeCommentNotices($user, $dismissals),
            $this->buyerMatchNotices($user, $dismissals),
        ));
    }

    public function dismiss(User $user, string $key): void
    {
        NotificationDismissal::query()->updateOrCreate(
            ['user_id' => $user->id, 'key' => $key],
            ['dismissed_at' => now()],
        );
    }

    /**
     * Līdi, kuriem ir pienācis norādītais saziņas datums. Atgādinājums
     * paliek redzams, līdz to aizver; ja datums tiek nomainīts, tas parādās
     * no jauna (atslēga satur datumu).
     *
     * @param  Collection<string, NotificationDismissal>  $dismissals
     * @return array<int, array<string, mixed>>
     */
    private function followUpNotices(User $user, Collection $dismissals): array
    {
        if ($user->isPhoto()) {
            return [];
        }

        return Client::query()
            ->where('status', 'lead')
            ->whereNotNull('follow_up_at')
            ->whereDate('follow_up_at', '<=', now()->toDateString())
            // Tikai klienta atbildīgajam aģentam - arī administratoriem.
            ->where('owner_user_id', $user->id)
            ->with('owner')
            ->orderBy('follow_up_at')
            ->get()
            ->reject(fn (Client $client): bool => $dismissals->has($this->followUpKey($client)))
            ->map(fn (Client $client): array => [
                'key' => $this->followUpKey($client),
                'type' => 'Follow-up',
                'type_color' => 'gray',
                'icon' => 'heroicon-o-calendar-days',
                'urgent' => false,
                'title' => $client->name,
                'url' => ClientResource::getUrl('view', ['record' => $client]),
                'fields' => array_values(array_filter([
                    ['label' => 'Saziņa', 'value' => $client->follow_up_at?->format('d.m.Y')],
                    $client->follow_up_note ? ['label' => 'Piezīme', 'value' => $client->follow_up_note] : null,
                    $client->phone ? ['label' => 'Tālrunis', 'value' => PhoneFormat::display($client->phone)] : null,
                    ($user->can('manage') && $client->owner) ? ['label' => 'Aģents', 'value' => $client->owner->name] : null,
                ])),
            ])
            ->values()
            ->all();
    }

    /**
     * Atslēga satur arī datumu, tāpēc cita datuma atgādinājums ir atsevišķs
     * paziņojums un pēc aizvēršanas atgriežas tikai tad, ja datums mainīts.
     */
    private function followUpKey(Client $client): string
    {
        return self::FOLLOW_UP_KEY_PREFIX.$client->id.':'.($client->follow_up_at?->toDateString() ?? '');
    }

    /**
     * @param  Collection<string, NotificationDismissal>  $dismissals
     * @return array<int, array<string, mixed>>
     */
    private function leadNotices(User $user, Collection $dismissals): array
    {
        return Client::query()
            ->where('status', 'lead')
            // Tikai klienta atbildīgajam aģentam - arī administratoriem.
            ->where('owner_user_id', $user->id)
            // Nerādām pavisam jaunu, neaiztiktu līdu tajā pašā dienā, kad tas
            // izveidots - dodam dienu, pirms tas sāk parādīties paziņojumos.
            ->where(function ($query): void {
                $query->where('created_at', '<', now()->startOfDay())
                    ->orWhereColumn('updated_at', '>', 'created_at');
            })
            // Ja līdam ir norādīts saziņas datums, vispārīgo līda paziņojumu
            // nerāda - konkrētais Follow-up atgādinājums parādās tikai no tā
            // datuma (skat. followUpNotices), nevis katru dienu pirms tam.
            ->whereNull('follow_up_at')
            ->with('owner')
            ->orderBy('updated_at')
            ->get()
            ->reject(fn (Client $client): bool => $this->dismissedToday($dismissals->get(self::LEAD_KEY_PREFIX.$client->id)))
            ->map(fn (Client $client): array => [
                'key' => self::LEAD_KEY_PREFIX.$client->id,
                'type' => 'Līds',
                'type_color' => 'gray',
                'icon' => 'heroicon-o-phone-arrow-up-right',
                'urgent' => false,
                'title' => $client->name,
                'url' => ClientResource::getUrl('view', ['record' => $client]),
                'fields' => array_values(array_filter([
                    $client->phone ? ['label' => 'Tālrunis', 'value' => PhoneFormat::display($client->phone)] : null,
                    $client->email ? ['label' => 'E-pasts', 'value' => $client->email] : null,
                    $client->source ? ['label' => 'Avots', 'value' => $client->source] : null,
                    ($user->can('manage') && $client->owner) ? ['label' => 'Aģents', 'value' => $client->owner->name] : null,
                ])),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<string, NotificationDismissal>  $dismissals
     * @return array<int, array<string, mixed>>
     */
    private function stalePropertyNotices(User $user, Collection $dismissals): array
    {
        if ($user->isPhoto()) {
            return [];
        }

        return CrmProperty::query()
            ->priceStatusStale()
            ->when(! $user->can('manage'), fn ($query) => $query->where('owner_user_id', $user->id))
            ->orderBy('price_status_changed_at')
            ->get()
            ->reject(fn (CrmProperty $property): bool => $this->staleDismissed($dismissals->get(self::STALE_KEY_PREFIX.$property->id), $property))
            ->map(fn (CrmProperty $property): array => [
                'key' => self::STALE_KEY_PREFIX.$property->id,
                'type' => 'Īpašums',
                'type_color' => 'gray',
                'icon' => 'heroicon-o-building-office-2',
                'urgent' => false,
                'title' => $property->title,
                'url' => CrmPropertyResource::getUrl('view', ['record' => $property]),
                'fields' => [
                    ['label' => 'Bez izmaiņām', 'value' => $property->daysWithoutPriceStatusChange().' dienas'],
                    ['label' => 'Pārdošanas sākums', 'value' => $property->sale_started_at?->format('d.m.Y') ?? '-'],
                    ['label' => 'Līguma periods', 'value' => $property->partnership_label],
                ],
            ])
            ->values()
            ->all();
    }

    /**
     * Jauni kontaktformas pieteikumi. Administratori saņem galvenās lapas
     * formas pieteikumus (un savu īpašumu pieteikumus); aģenti - tikai savu
     * īpašumu pieteikumus. Pēc aizvēršanas pieteikums vairs neatgriežas.
     *
     * @param  Collection<string, NotificationDismissal>  $dismissals
     * @return array<int, array<string, mixed>>
     */
    private function formSubmissionNotices(User $user, Collection $dismissals): array
    {
        if ($user->isPhoto()) {
            return [];
        }

        return WpformEntry::query()
            ->with('property')
            ->where('status', 'new')
            ->when(
                $user->can('manage'),
                fn ($query) => $query->where(fn ($q) => $q
                    ->whereNull('property_id')
                    ->orWhereHas('property', fn ($property) => $property->where('owner_user_id', $user->id))),
                fn ($query) => $query->whereHas(
                    'property',
                    fn ($property) => $property->where('owner_user_id', $user->id),
                ),
            )
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->reject(fn (WpformEntry $entry): bool => $dismissals->has(self::FORM_KEY_PREFIX.$entry->id))
            ->take(10)
            ->map(fn (WpformEntry $entry): array => [
                'key' => self::FORM_KEY_PREFIX.$entry->id,
                'type' => 'Pieteikums',
                'type_color' => 'gray',
                'icon' => 'heroicon-o-inbox-stack',
                'urgent' => false,
                'title' => $entry->property?->title
                    ?? $entry->fieldValue('Jūsu vārds')
                    ?? $entry->form_name,
                'url' => WpformEntryResource::getUrl('view', ['record' => $entry]),
                'fields' => array_values(array_filter([
                    ['label' => 'Forma', 'value' => $entry->form_name],
                    $entry->fieldValue('Jūsu vārds') ? ['label' => 'Vārds', 'value' => $entry->fieldValue('Jūsu vārds')] : null,
                    $entry->fieldValue('Telefona numurs') ? ['label' => 'Tālrunis', 'value' => PhoneFormat::display((string) $entry->fieldValue('Telefona numurs'))] : null,
                    $entry->fieldValue('E-pasts') ? ['label' => 'E-pasts', 'value' => $entry->fieldValue('E-pasts')] : null,
                ])),
            ])
            ->values()
            ->all();
    }

    /**
     * Jauni komentāri zem materiāliem un kursiem, tikai administratoriem.
     * Viena kartīte uz mērķi (materiāls vai kurss); pēc aizvēršanas tā
     * atgriežas, tiklīdz parādās jauns komentārs. Bez aizvēršanas rāda
     * pēdējo 7 dienu komentārus, lai pēc ieviešanas neuzpeld visa vēsture.
     *
     * @param  Collection<string, NotificationDismissal>  $dismissals
     * @return array<int, array<string, mixed>>
     */
    private function knowledgeCommentNotices(User $user, Collection $dismissals): array
    {
        if (! $user->can('manage')) {
            return [];
        }

        return KnowledgeComment::query()
            ->with(['user', 'article', 'category'])
            ->where('created_at', '>=', now()->subDays(7))
            ->where(function ($query): void {
                $query->whereNotNull('knowledge_article_id')
                    ->orWhereNotNull('knowledge_category_id');
            })
            ->orderByDesc('created_at')
            ->get()
            ->reject(function (KnowledgeComment $comment) use ($dismissals): bool {
                $dismissedAt = $dismissals->get($this->knowledgeCommentKey($comment))?->dismissed_at;

                return $dismissedAt !== null && $dismissedAt->gt($comment->created_at);
            })
            ->groupBy(fn (KnowledgeComment $comment): string => $comment->knowledge_article_id
                ? 'article:'.$comment->knowledge_article_id
                : 'category:'.$comment->knowledge_category_id)
            ->map(function (Collection $comments): array {
                /** @var KnowledgeComment $comment */
                $comment = $comments->first();

                return [
                    'key' => $this->knowledgeCommentKey($comment),
                    'type' => 'Komentārs',
                    'type_color' => 'gray',
                    'icon' => 'heroicon-o-chat-bubble-left-right',
                    'urgent' => false,
                    'title' => $comment->targetTitle(),
                    'url' => $comment->targetUrl(),
                    'fields' => array_values(array_filter([
                        ['label' => 'Komentēja', 'value' => $comment->user?->name],
                        $comment->step_index !== null
                            ? ['label' => 'Solis', 'value' => $comment->stepTitle()]
                            : null,
                        ['label' => 'Komentārs', 'value' => Str::limit($comment->body, 80)],
                    ])),
                ];
            })
            ->values()
            ->take(10)
            ->all();
    }

    private function knowledgeCommentKey(KnowledgeComment $comment): string
    {
        return $comment->knowledge_article_id
            ? 'knowledge_comment:article:'.$comment->knowledge_article_id
            : 'knowledge_comment:category:'.$comment->knowledge_category_id;
    }

    /**
     * Pircēju atbilstības paziņojumi. Objekta aģentam viens paziņojums par
     * īpašumu ar visiem atbilstošajiem pircējiem; pircēja aģentam viens
     * paziņojums par klientu ar visiem atbilstošajiem objektiem. Ja abus
     * pārvalda viens pats aģents, pietiek ar objekta paziņojumu.
     * Nosūtītie/atbildētie piedāvājumi vairs netiek ieteikti.
     *
     * @param  Collection<string, NotificationDismissal>  $dismissals
     * @return array<int, array<string, mixed>>
     */
    private function buyerMatchNotices(User $user, Collection $dismissals): array
    {
        if ($user->isPhoto() || $user->isStudent()) {
            return [];
        }

        $matches = app(BuyerMatcher::class)->unofferedMatches($user);

        if ($matches === []) {
            return [];
        }

        $notices = [];

        $byProperty = collect($matches)->groupBy(fn (array $match): int => (int) $match['property']->id);

        foreach ($byProperty as $propertyId => $group) {
            /** @var CrmProperty $property */
            $property = $group->first()['property'];

            if ((int) $property->owner_user_id !== (int) $user->id) {
                continue;
            }

            $fingerprint = $this->buyerMatchPropertyFingerprint($property, $group);
            $key = self::BUYER_MATCH_PROPERTY_PREFIX.$propertyId.':'.$fingerprint;

            if ($dismissals->has($key)) {
                continue;
            }

            $buyerLabels = $group->map(function (array $match): string {
                $label = $match['client']->name;

                if ($match['over_budget_percent'] !== null) {
                    $label .= ' (+'.rtrim(rtrim(number_format((float) $match['over_budget_percent'], 1, ',', ''), '0'), ',').'% virs budžeta)';
                }

                return $label;
            })->values()->all();

            $notices[] = [
                'key' => $key,
                'type' => 'Pircēju atbilstība',
                'type_color' => 'gray',
                'icon' => 'heroicon-o-user-group',
                'urgent' => false,
                'title' => $property->title,
                'url' => CrmPropertyResource::getUrl('view', ['record' => $property]),
                'fields' => [
                    ['label' => 'Pircēji', 'value' => implode(', ', $buyerLabels)],
                    ['label' => 'Cena', 'value' => $property->price_display],
                ],
            ];
        }

        $byClient = collect($matches)->groupBy(fn (array $match): int => (int) $match['client']->id);

        foreach ($byClient as $clientId => $group) {
            /** @var Client $client */
            $client = $group->first()['client'];

            if ((int) $client->owner_user_id !== (int) $user->id) {
                continue;
            }

            // Viena un tā paša aģenta abas puses jau parādās objekta paziņojumā.
            $group = $group->reject(
                fn (array $match): bool => (int) $match['property']->owner_user_id === (int) $client->owner_user_id,
            )->values();

            if ($group->isEmpty()) {
                continue;
            }

            $fingerprint = $this->buyerMatchClientFingerprint($client, $group);
            $key = self::BUYER_MATCH_CLIENT_PREFIX.$clientId.':'.$fingerprint;

            if ($dismissals->has($key)) {
                continue;
            }

            $propertyLabels = $group->map(function (array $match): string {
                $label = $match['property']->title;

                if ($match['over_budget_percent'] !== null) {
                    $label .= ' (+'.rtrim(rtrim(number_format((float) $match['over_budget_percent'], 1, ',', ''), '0'), ',').'% virs budžeta)';
                }

                return $label;
            })->values()->all();

            $notices[] = [
                'key' => $key,
                'type' => 'Pircēju atbilstība',
                'type_color' => 'gray',
                'icon' => 'heroicon-o-user-group',
                'urgent' => false,
                'title' => $client->name,
                'url' => ClientResource::getUrl('view', ['record' => $client]),
                'fields' => [
                    ['label' => 'Īpašumi', 'value' => implode(', ', $propertyLabels)],
                    ['label' => 'Budžets', 'value' => $client->buyer_budget_max ? number_format((float) $client->buyer_budget_max, 0, ',', ' ').' €' : '-'],
                ],
            ];
        }

        return $notices;
    }

    /** @param  Collection<int, array<string, mixed>>  $group */
    private function buyerMatchPropertyFingerprint(CrmProperty $property, Collection $group): string
    {
        $buyers = $group->map(fn (array $match): string => implode(':', [
            $match['client']->id,
            (string) ($match['client']->buyer_budget_max ?? ''),
            (string) ($match['over_budget_percent'] ?? ''),
        ]))->sort()->values()->all();

        return md5(json_encode([
            'price' => (string) $property->price_eur,
            'buyers' => $buyers,
        ]));
    }

    /** @param  Collection<int, array<string, mixed>>  $group */
    private function buyerMatchClientFingerprint(Client $client, Collection $group): string
    {
        $properties = $group->map(fn (array $match): string => implode(':', [
            $match['property']->id,
            (string) $match['property']->price_eur,
            (string) ($match['over_budget_percent'] ?? ''),
        ]))->sort()->values()->all();

        return md5(json_encode([
            'budget' => (string) ($client->buyer_budget_max ?? ''),
            'properties' => $properties,
        ]));
    }

    /**
     * Paziņojums ir aizvērts tikai šodien - nākamajā dienā tas parādās
     * atkal (kamēr pastāv tā pamatnosacījums).
     */
    private function dismissedToday(?NotificationDismissal $dismissal): bool
    {
        return (bool) $dismissal?->dismissed_at?->isToday();
    }

    private function staleDismissed(?NotificationDismissal $dismissal, CrmProperty $property): bool
    {
        if (! $dismissal?->dismissed_at) {
            return false;
        }

        // Atgriežas tikai pēc tam, kad cena/statuss mainīts pēc aizvēršanas.
        return $dismissal->dismissed_at->gt($property->price_status_changed_at ?? $property->updated_at);
    }
}
