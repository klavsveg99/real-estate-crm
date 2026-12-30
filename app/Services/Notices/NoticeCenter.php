<?php

declare(strict_types=1);

namespace App\Services\Notices;

use App\Filament\Admin\Pages\MyReport;
use App\Filament\Admin\Resources\ClientResource;
use App\Filament\Admin\Resources\CrmPropertyResource;
use App\Filament\Admin\Resources\UserResource;
use App\Filament\Admin\Resources\WeeklyReportResource;
use App\Filament\Admin\Resources\WpformEntryResource;
use App\Models\AgentWeeklyReport;
use App\Models\Client;
use App\Models\CrmProperty;
use App\Models\KnowledgeComment;
use App\Models\NotificationDismissal;
use App\Models\User;
use App\Models\WpformEntry;
use App\Services\AgentReports\AgentReportingService;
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
            $this->weeklyReportReminders($user, $dismissals),
            $this->weeklyReportSummaries($user, $dismissals),
            $this->tierReachedNotices($user, $dismissals),
            $this->personalRecordNotices($user, $dismissals),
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
     * Piektdien un svētdien (pēc 18:00) atgādina aģentiem par nedēļas
     * atskaiti. Paziņojumi nāk no viena avota, tāpēc tie paši parādās gan
     * augšējā labā stūra popupā, gan "Šodien jāizdara".
     *
     * @param  Collection<string, NotificationDismissal>  $dismissals
     * @return array<int, array<string, mixed>>
     */
    private function weeklyReportReminders(User $user, Collection $dismissals): array
    {
        if (! $user->isAgent()) {
            return [];
        }

        $service = app(AgentReportingService::class);
        $weekStart = $service->currentWeekStart();
        $weekEnd = $weekStart->copy()->addDays(6)->endOfDay();
        $open = $weekStart->copy()->addDays(4)->startOfDay();

        if (now()->lt($open) || now()->gt($weekEnd)) {
            return [];
        }

        $report = $service->reportFor($user, $weekStart);
        if ($report?->isSubmitted()) {
            return [];
        }

        $late = now()->gte($weekStart->copy()->addDays(6)->setTime(18, 0));
        $key = 'weekly_report_reminder:'.$weekStart->toDateString().($late ? ':late' : '');

        if ($dismissals->has($key)) {
            return [];
        }

        return [[
            'key' => $key,
            'type' => 'Nedēļas atskaite',
            'type_color' => 'gray',
            'icon' => $late ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-clipboard-document-check',
            'urgent' => $late,
            'title' => $late ? 'Atgādinājums: iesniedz nedēļas atskaiti' : 'Aizpildi nedēļas atskaiti',
            'url' => MyReport::getUrl(),
            'fields' => array_values(array_filter([
                ['label' => 'Nedēļa', 'value' => $weekStart->format('d.m').' - '.$weekStart->copy()->addDays(6)->format('d.m.Y')],
                ['label' => 'Termiņš', 'value' => 'Svētdien, 23:59'],
                $late ? ['label' => 'Atlikušais laiks', 'value' => 'Līdz šodienas 23:59'] : null,
            ])),
        ]];
    }

    /**
     * Pirmdienas kopsavilkums aģentam un administratoriem (tikai CRM).
     *
     * @param  Collection<string, NotificationDismissal>  $dismissals
     * @return array<int, array<string, mixed>>
     */
    private function weeklyReportSummaries(User $user, Collection $dismissals): array
    {
        if (! now()->isMonday() || $user->isPhoto() || $user->isStudent()) {
            return [];
        }

        $service = app(AgentReportingService::class);
        $weekStart = $service->currentWeekStart()->copy()->subWeek();

        if ($user->isAgent()) {
            $key = 'weekly_report_summary:'.$weekStart->toDateString();
            if ($dismissals->has($key)) {
                return [];
            }

            $report = $service->reportFor($user, $weekStart);
            $previousReport = $service->reportFor($user, $weekStart->copy()->subWeek());
            $points = $report?->isSubmitted() ? $service->reportPoints($report) : 0;
            $previousPoints = $previousReport?->isSubmitted() ? $service->reportPoints($previousReport) : 0;

            return [[
                'key' => $key,
                'type' => 'Nedēļas kopsavilkums',
                'type_color' => 'gray',
                'icon' => 'heroicon-o-chart-bar',
                'urgent' => false,
                'title' => $report?->isSubmitted() ? 'Pagājušās nedēļas rezultāti' : 'Nedēļas atskaite nav iesniegta',
                'url' => MyReport::getUrl(['week' => $weekStart->toDateString()]),
                'fields' => $report?->isSubmitted() ? [
                    ['label' => 'Punkti', 'value' => (string) $points],
                    ['label' => 'Jaunas sadarbības', 'value' => (string) $report->new_partnerships],
                    ['label' => 'Darījumi', 'value' => (string) $report->deals],
                    ['label' => 'Pret iepriekšējo nedēļu', 'value' => ($points - $previousPoints >= 0 ? '+' : '').($points - $previousPoints)],
                ] : [
                    ['label' => 'Nedēļa', 'value' => $weekStart->format('d.m').' - '.$weekStart->copy()->addDays(6)->format('d.m.Y')],
                    ['label' => 'Statuss', 'value' => 'Nav iesniegts'],
                ],
            ]];
        }

        if (! $user->can('manage')) {
            return [];
        }

        $key = 'weekly_report_summary_admin:'.$weekStart->toDateString();
        if ($dismissals->has($key)) {
            return [];
        }

        $rows = $service->weekTeamRows($weekStart);

        return [[
            'key' => $key,
            'type' => 'Nedēļas kopsavilkums',
            'type_color' => 'gray',
            'icon' => 'heroicon-o-chart-bar',
            'urgent' => false,
            'title' => 'Aģentu nedēļas kopsavilkums',
            'url' => WeeklyReportResource::getUrl('index'),
            'fields' => [
                ['label' => 'Nedēļa', 'value' => $weekStart->format('d.m').' - '.$weekStart->copy()->addDays(6)->format('d.m.Y')],
                ['label' => 'Iesnieguši', 'value' => $rows['submitted_count'].' / '.$rows['agent_count']],
                ['label' => 'Punkti kopā', 'value' => (string) $rows['totals']['points']],
                ['label' => 'Jaunas sadarbības', 'value' => (string) $rows['totals']['new_partnerships']],
                ['label' => 'Darījumi', 'value' => (string) $rows['totals']['deals']],
            ],
        ]];
    }

    /**
     * Sasniegtais mēneša līmenis: aģentam un administratoriem.
     *
     * @param  Collection<string, NotificationDismissal>  $dismissals
     * @return array<int, array<string, mixed>>
     */
    private function tierReachedNotices(User $user, Collection $dismissals): array
    {
        if ($user->isPhoto() || $user->isStudent()) {
            return [];
        }

        $service = app(AgentReportingService::class);
        $month = now()->format('Y-m');
        $notices = [];

        if ($user->isAgent()) {
            $points = $service->monthPoints($user, now()->year, now()->month);

            foreach ([1000 => 'gold', 500 => 'silver'] as $threshold => $level) {
                if ($points < $threshold) {
                    continue;
                }

                $key = 'tier_reached:'.$month.':'.$level;
                if ($dismissals->has($key)) {
                    break;
                }

                $label = $level === 'gold' ? 'Zelta' : 'Sudraba';
                $percent = $level === 'gold' ? '60%' : '55%';

                $notices[] = [
                    'key' => $key,
                    'type' => 'Līmenis',
                    'type_color' => 'gray',
                    'icon' => 'heroicon-o-trophy',
                    'urgent' => false,
                    'title' => 'Sasniegts '.$label.' līmenis',
                    'url' => MyReport::getUrl(),
                    'fields' => [
                        ['label' => 'Punkti šomēnes', 'value' => (string) $points],
                        ['label' => 'Nākamajā mēnesī', 'value' => $percent.' no komisijas'],
                    ],
                ];

                break;
            }

            return $notices;
        }

        if (! $user->can('manage')) {
            return [];
        }

        foreach ($service->activeAgents() as $agent) {
            $points = $service->monthPoints($agent, now()->year, now()->month);

            $level = $points >= 1000 ? 'gold' : ($points >= 500 ? 'silver' : null);
            if ($level === null) {
                continue;
            }

            $key = 'admin_tier_reached:'.$agent->id.':'.$month.':'.$level;
            if ($dismissals->has($key)) {
                continue;
            }

            $label = $level === 'gold' ? 'Zelta' : 'Sudraba';
            $percent = $level === 'gold' ? '60%' : '55%';

            $notices[] = [
                'key' => $key,
                'type' => 'Līmenis',
                'type_color' => 'gray',
                'icon' => 'heroicon-o-trophy',
                'urgent' => false,
                'title' => $agent->name,
                'url' => UserResource::getUrl('view', ['record' => $agent]),
                'fields' => [
                    ['label' => 'Sasniegts', 'value' => $label.' līmenis'],
                    ['label' => 'Punkti šomēnes', 'value' => (string) $points],
                    ['label' => 'Nākamajā mēnesī', 'value' => $percent.' no komisijas'],
                ],
            ];
        }

        return $notices;
    }

    /**
     * Jauni personīgie rekordi no pēdējās iesniegtās atskaites.
     *
     * @param  Collection<string, NotificationDismissal>  $dismissals
     * @return array<int, array<string, mixed>>
     */
    private function personalRecordNotices(User $user, Collection $dismissals): array
    {
        if (! $user->isAgent()) {
            return [];
        }

        $notices = [];
        $report = AgentWeeklyReport::query()
            ->where('user_id', $user->id)
            ->whereNotNull('submitted_at')
            ->orderByDesc('week_start')
            ->first();

        $recordEvents = $report?->record_events;
        if (is_array($recordEvents) && $recordEvents !== []) {
            $key = 'personal_record:'.$report->id;
            if (! $dismissals->has($key)) {
                $first = reset($recordEvents);
                $otherLabels = collect($recordEvents)->pluck('label')->filter()->values()->slice(1);

                $fields = [
                    ['label' => 'Rekords', 'value' => (string) ($first['label'] ?? '')],
                    ['label' => 'Rezultāts', 'value' => (string) ($first['value'] ?? '')],
                    ['label' => 'Iepriekš', 'value' => (string) ($first['previous'] ?? '0')],
                ];

                if ($otherLabels->isNotEmpty()) {
                    $fields[] = ['label' => 'Citi rekordi', 'value' => Str::limit($otherLabels->implode(', '), 90)];
                }

                $notices[] = [
                    'key' => $key,
                    'type' => 'Rekords',
                    'type_color' => 'gray',
                    'icon' => 'heroicon-o-trophy',
                    'urgent' => false,
                    'title' => 'Jauns personīgais rekords!',
                    'url' => MyReport::getUrl(),
                    'fields' => $fields,
                ];
            }
        }

        $property = CrmProperty::query()
            ->where('owner_user_id', $user->id)
            ->where('status', 'sold')
            ->whereNotNull('sold_at')
            ->orderByDesc('sold_at')
            ->orderByDesc('id')
            ->first();

        if ($property && $property->sold_at && $property->sold_at->gte(now()->subDays(14)) && $property->isNewPriceRecord()) {
            $key = 'price_record:'.$property->id;
            if (! $dismissals->has($key)) {
                $previousMax = (float) CrmProperty::query()
                    ->where('owner_user_id', $user->id)
                    ->where('status', 'sold')
                    ->whereKeyNot($property->id)
                    ->whereNotNull('final_price_eur')
                    ->max('final_price_eur');

                $notices[] = [
                    'key' => $key,
                    'type' => 'Rekords',
                    'type_color' => 'gray',
                    'icon' => 'heroicon-o-trophy',
                    'urgent' => false,
                    'title' => 'Jauns personīgais rekords!',
                    'url' => CrmPropertyResource::getUrl('view', ['record' => $property]),
                    'fields' => [
                        ['label' => 'Dārgākais pārdotais objekts', 'value' => number_format((float) $property->final_price_eur, 0, ',', ' ').' €'],
                        ['label' => 'Iepriekš', 'value' => number_format($previousMax, 0, ',', ' ').' €'],
                        ['label' => 'Objekts', 'value' => $property->title],
                    ],
                ];
            }
        }

        return $notices;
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
