<?php

declare(strict_types=1);

namespace App\Services\Announcements;

use App\Filament\Admin\Pages\MyProfile;
use App\Filament\Admin\Pages\MyReport;
use App\Filament\Admin\Resources\PropertySearchResource;
use App\Filament\Admin\Resources\UserResource;
use App\Filament\Admin\Resources\WeeklyReportResource;
use App\Filament\Admin\Resources\WpformEntryResource;
use App\Models\FeatureAnnouncementView;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * One-time "new feature" popups. Add a new entry to definitions() and the
 * popup appears once for every matching user; no bespoke Blade partial or
 * route is needed. All unseen announcements are combined into one popup,
 * newest first, with each announcement/page shown as a popup page.
 */
class FeatureAnnouncements
{
    /**
     * All unseen announcements for the user, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pendingFor(User $user): array
    {
        if (! Schema::hasTable('feature_announcement_views')) {
            return [];
        }

        $seen = FeatureAnnouncementView::query()
            ->where('user_id', $user->id)
            ->pluck('feature_key')
            ->all();

        $pending = [];

        foreach ($this->definitions() as $key => $definition) {
            if (in_array($key, $seen, true)) {
                continue;
            }

            $audience = $definition['audience'] ?? null;
            if ($audience instanceof \Closure && ! $audience($user)) {
                continue;
            }

            $rawPages = $definition['pages'] ?? [[
                'title' => $definition['title'],
                'body' => $definition['body'] ?? '',
                'body_html' => $definition['body_html'] ?? null,
                'bullets' => $definition['bullets'] ?? [],
                'link_label' => $definition['link_label'] ?? null,
                'link_url' => $definition['link_url'] ?? null,
            ]];

            $pages = [];
            foreach ($rawPages as $page) {
                $linkUrl = $page['link_url'] ?? null;
                if ($linkUrl instanceof \Closure) {
                    $linkUrl = $linkUrl($user);
                }

                $bodyHtml = $page['body_html'] ?? null;
                if ($bodyHtml instanceof \Closure) {
                    $bodyHtml = $bodyHtml($user);
                }

                $pages[] = [
                    'title' => (string) ($page['title'] ?? ''),
                    'body' => (string) ($page['body'] ?? ''),
                    'body_html' => $bodyHtml,
                    'bullets' => $page['bullets'] ?? [],
                    'link_label' => $page['link_label'] ?? null,
                    'link_url' => $linkUrl,
                ];
            }

            $first = $pages[0] ?? [
                'title' => '', 'body' => '', 'body_html' => null,
                'bullets' => [], 'link_label' => null, 'link_url' => null,
            ];

            $pending[] = [
                'key' => $key,
                'kicker' => $definition['kicker'],
                'title' => $first['title'],
                'body' => $first['body'],
                'body_html' => $first['body_html'],
                'bullets' => $first['bullets'],
                'link_label' => $first['link_label'],
                'link_url' => $first['link_url'],
                'pages' => $pages,
            ];
        }

        return $pending;
    }

    /** @return array<string, mixed>|null */
    public function nextFor(User $user): ?array
    {
        return $this->pendingFor($user)[0] ?? null;
    }

    public function markSeen(User $user, string $key): void
    {
        if (! array_key_exists($key, $this->definitions())) {
            return;
        }

        if (! Schema::hasTable('feature_announcement_views')) {
            return;
        }

        FeatureAnnouncementView::query()->updateOrCreate(
            ['user_id' => $user->id, 'feature_key' => $key],
            ['seen_at' => now()],
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function definitions(): array
    {
        return [
            // Newer announcements first: pending notices are shown in array
            // order across popup pages.
            'jaunais-gads-2027' => [
                'kicker' => 'Sveiciens',
                'title' => 'Laimīgu jauno gadu!',
                'body' => "Novēlu jums visiem veiksmīgu, laimīgu un izaugsmes pilnu jauno gadu!\n- Roberts",
                'audience' => fn (User $user): bool => true,
            ],

            'admin-parskati' => [
                'kicker' => 'Kas jauns',
                'title' => 'Administrācijas iespējas',
                'pages' => [
                    [
                        'title' => 'Aģentu pārskati',
                        'body' => 'Visi aģentu nedēļas pārskati vienā sarakstā.',
                        'bullets' => [
                            'Pārskatus var skatīt, labot un pievienot arī par izlaistu nedēļu.',
                            'Var labot skaitļus, aktivitāšu daudzumus un noraidīt rindas; izmaiņas saglabājas vēsturē.',
                            'Aģents savu pārskatu var labot līdz svētdienas 23:59, pēc tam tikai administrators.',
                        ],
                    ],
                    [
                        'title' => 'Aktivitātes un mērķi',
                        'body' => 'Aktivitātes, to punktu vērtības un mērķus iestati administrācijā.',
                        'bullets' => [
                            'Iestatījumi → Nedēļas pārskats: pievieno, labo un dzēš līdu aktivitātes, to vienības un punktu vērtības.',
                            'Aktīvās aktivitātes parādās aģentu formā; noraidīto rindu punkti netiek skaitīti.',
                            'Nedēļas mērķus katram aģentam iestati sadaļā Aģenti → aģenta profils → Nedēļas mērķi.',
                        ],
                    ],
                    [
                        'title' => 'Komisijas un īpašumi',
                        'body' => 'Aģenta daļu īpašumā CRM aprēķina automātiski.',
                        'bullets' => [
                            'Aģenta daļa: 0-499 p. = 50%, 500-999 p. = 55%, 1000+ p. = 60%.',
                            'Komisijai, kas saņemta mēnesī, piemēro iepriekšējā mēneša punktu līmeni.',
                            'Aģenta daļu zem Komisija % aprēķina, kad īpašums kļūst Pārdots, un pārrēķina, mainot komisijas datumu vai aģentu.',
                        ],
                    ],
                    [
                        'title' => 'Panelis un paziņojumi',
                        'body' => 'Komandas rādītāji un atgādinājumi vienā skatā.',
                        'bullets' => [
                            'Panelī redzami aģentu nedēļas rādītāji, grafiki, vidējais aktivitātes līmenis un gada kopsummas.',
                            'Pirmdien 10:00 aģentiem, kuri nav iesnieguši pārskatu, aiziet viens atgādinājuma e-pasts.',
                            'Pārējie atgādinājumi un paziņojumi parādās CRM sadaļā Šodien jāizdara.',
                        ],
                        'link_label' => 'Atvērt aģentu pārskatus',
                        'link_url' => fn (User $user): string => WeeklyReportResource::getUrl('index'),
                    ],
                ],
                'audience' => fn (User $user): bool => $user->isAdmin(),
            ],

            'mans-parskats' => [
                'kicker' => 'Kas jauns',
                'title' => 'Mans pārskats',
                'body' => 'Tava jaunā personīgā lapa ar nedēļas pārskatu, punktiem un izaugsmi.',
                'bullets' => [
                    'Aizpildi nedēļas pārskatu no piektdienas līdz svētdienas 23:59.',
                    'Krāj punktus par līdu darbībām un pacel savu komisiju.',
                    'Seko rekordiem un sasniegumiem',
                ],
                'link_label' => 'Atvērt manu pārskatu',
                'link_url' => fn (User $user): string => MyReport::getUrl(),
                'audience' => fn (User $user): bool => $user->isAgent(),
            ],

            'pieteikumi' => [
                'kicker' => 'Kas jauns',
                'title' => 'Kontaktformas pieteikumi',
                'body' => 'Tagad saņemsiet kontaktformas pieteikumus jūsu īpašumiem e-pastā un CRM paziņojumos.',
                'body_html' => fn (): string => 'Tagad saņemsiet kontaktformas pieteikumus jūsu īpašumiem e-pastā un CRM paziņojumos. '
                    .'Skatiet visus savus pieteikumus admin sadaļā '
                    .'<a href="'.e(WpformEntryResource::getUrl('index')).'" class="font-semibold underline">Pieteikumi</a>.',
                'link_label' => null,
                'link_url' => null,
                'audience' => fn (User $user): bool => $user->isAgent(),
            ],

            'signature' => [
                'kicker' => 'Kas jauns',
                'title' => 'Jauns e-pasta paraksts',
                'body' => 'Visiem lietotājiem ir izveidots vienots e-pasta paraksts.',
                'bullets' => [
                    'Tas automātiski parādās katra no CRM nosūtītā e-pasta beigās.',
                    'Parakstā ir jūsu foto, vārds, amats, e-pasts un tālrunis, ja tas norādīts.',
                ],
                'link_label' => 'Rediģēt parakstu',
                'link_url' => fn (User $user): ?string => $user->isAdmin()
                    ? UserResource::getUrl('edit', ['record' => $user])
                    : ((! $user->isPhoto() && ! $user->isStudent()) ? MyProfile::getUrl() : null),
                'audience' => fn (User $user): bool => true,
            ],

            'mekletaji' => [
                'kicker' => 'Kas jauns - CRM 2.0',
                'title' => 'Meklētāji',
                'body' => 'Jauna sadaļa, kas meklē ss.lv un city24.lv portālos un savāc atrastos sludinājumus vienā vietā.',
                'bullets' => [
                    'Regulāras pārbaudes: ik pēc 6 stundām, katru dienu vai reizi nedēļā.',
                    'Atrastos objektus vari atvērt sludinājumā, atzīmēt apskatītus vai atzīmēt vairākus uzreiz.',
                    'No atrastā objekta vari pievienot CRM īpašumu ar jau aizpildītu nosaukumu, cenu, platību un atrašanās vietu.',
                ],
                'link_label' => 'Apskatīt Meklētājus',
                'link_url' => fn (User $user): string => PropertySearchResource::getUrl('index'),
                'audience' => fn (User $user): bool => ! $user->isPhoto() && ! $user->isStudent(),
            ],
        ];
    }
}
