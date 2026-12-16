<?php

declare(strict_types=1);

namespace App\Services\Buyers;

use App\Models\BuyerPropertyOffer;
use App\Models\Client;
use App\Models\CrmProperty;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Pircēju preferenču salīdzināšana ar pārdošanā esošiem īpašumiem.
 *
 * Nosacījumi: aktīvs pircēja statuss, sakrīt īpašuma veids un lokācija,
 * platība (ja norādīta) ir diapazonā, cena (ja norādīts budžets) nepārsniedz
 * maksimālo budžetu vairāk par iestatīto procentu.
 */
class BuyerMatcher
{
    private const LAND_CATEGORIES = ['Zeme', 'Mežs', 'Lauksaimniecības zeme', 'Attīstības objekts'];

    public function tolerancePercent(?User $user = null): float
    {
        $user ??= auth()->user();

        return $user instanceof User ? $user->buyerMatchTolerancePercent() : 10.0;
    }

    /**
     * @return array{over_budget_percent: float|null}|null
     */
    public function matchResult(Client $client, CrmProperty $property, ?User $user = null): ?array
    {
        if ($client->trashed() || ! $client->isActiveBuyer()) {
            return null;
        }

        if ($property->status !== 'published') {
            return null;
        }

        $types = array_values(array_filter((array) ($client->buyer_property_types ?? []), 'filled'));

        $locations = array_values(array_filter(
            array_map(fn ($value): string => trim((string) $value), (array) ($client->buyer_locations ?? [])),
            fn (string $value): bool => $value !== '',
        ));

        if ($types === [] || $locations === []) {
            return null;
        }

        if (! in_array($property->category, $types, true)) {
            return null;
        }

        if (! $this->locationMatches($locations, $property)) {
            return null;
        }

        $areaMin = $client->buyer_area_min !== null ? (float) $client->buyer_area_min : 0.0;
        $areaMax = $client->buyer_area_max !== null ? (float) $client->buyer_area_max : 0.0;

        if ($areaMin > 0 || $areaMax > 0) {
            $area = $this->propertyArea($property);

            if ($area <= 0) {
                return null;
            }

            if ($areaMin > 0 && $area < $areaMin) {
                return null;
            }

            if ($areaMax > 0 && $area > $areaMax) {
                return null;
            }
        }

        $budgetMin = $client->buyer_budget_min !== null ? (float) $client->buyer_budget_min : 0.0;
        $budgetMax = $client->buyer_budget_max !== null ? (float) $client->buyer_budget_max : 0.0;
        $price = (float) ($property->price_eur ?? 0);
        $overBudgetPercent = null;

        if ($budgetMin > 0 || $budgetMax > 0) {
            // "Cena pēc pieprasījuma" nav pārbaudāma pret budžetu.
            if ($price <= 0) {
                return null;
            }

            if ($budgetMin > 0 && $price < $budgetMin) {
                return null;
            }

            if ($budgetMax > 0) {
                $limit = $budgetMax * (1 + $this->tolerancePercent($user) / 100);

                if ($price > $limit + 0.005) {
                    return null;
                }

                if ($price > $budgetMax) {
                    $overBudgetPercent = round(($price - $budgetMax) / $budgetMax * 100, 1);
                }
            }
        }

        return ['over_budget_percent' => $overBudgetPercent];
    }

    /**
     * @return Collection<int, array{property: CrmProperty, over_budget_percent: float|null, offer: BuyerPropertyOffer|null}>
     */
    public function matchesForClient(Client $client, bool $includeOffered = true, ?User $user = null): Collection
    {
        if (! $client->isActiveBuyer()) {
            return collect();
        }

        $offers = $client->buyerOffers()->get()->keyBy('crm_property_id');

        return CrmProperty::query()
            ->where('status', 'published')
            ->with(['owner', 'attachments'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(function (CrmProperty $property) use ($client, $offers, $user): ?array {
                $result = $this->matchResult($client, $property, $user);

                if ($result === null) {
                    return null;
                }

                return [
                    'property' => $property,
                    'over_budget_percent' => $result['over_budget_percent'],
                    'offer' => $offers->get($property->id),
                ];
            })
            ->filter()
            ->when(! $includeOffered, fn (Collection $rows): Collection => $rows->filter(
                fn (array $row): bool => $row['offer']?->sent_at === null && $row['offer']?->response_status === null
            ))
            ->sortBy(fn (array $row): array => [$row['over_budget_percent'] !== null ? 1 : 0, (float) $row['property']->price_eur])
            ->values();
    }

    /**
     * @return Collection<int, array{client: Client, over_budget_percent: float|null, offer: BuyerPropertyOffer|null}>
     */
    public function matchesForProperty(CrmProperty $property, ?User $user = null): Collection
    {
        if ($property->status !== 'published') {
            return collect();
        }

        $offers = $property->buyerOffers()->get()->keyBy('client_id');

        return Client::query()
            ->where('buyer_status', 'active')
            ->with(['owner', 'attachments'])
            ->orderBy('name')
            ->get()
            ->map(function (Client $client) use ($property, $offers, $user): ?array {
                $result = $this->matchResult($client, $property, $user);

                if ($result === null) {
                    return null;
                }

                return [
                    'client' => $client,
                    'over_budget_percent' => $result['over_budget_percent'],
                    'offer' => $offers->get($client->id),
                ];
            })
            ->filter()
            ->sortBy(fn (array $row): array => [$row['over_budget_percent'] !== null ? 1 : 0, mb_strtolower($row['client']->name)])
            ->values();
    }

    /**
     * Visas vēl nenosūtītās atbilstības paziņojumiem.
     *
     * @return array<int, array{client: Client, property: CrmProperty, over_budget_percent: float|null}>
     */
    public function unofferedMatches(?User $user = null): array
    {
        $sentKeys = BuyerPropertyOffer::query()
            ->where(function ($query): void {
                $query->whereNotNull('sent_at')->orWhereNotNull('response_status');
            })
            ->get(['client_id', 'crm_property_id'])
            ->mapWithKeys(fn (BuyerPropertyOffer $offer): array => [
                $offer->client_id.':'.$offer->crm_property_id => true,
            ]);

        $clients = Client::query()
            ->where('buyer_status', 'active')
            ->with('owner')
            ->orderBy('name')
            ->get();

        $properties = CrmProperty::query()
            ->where('status', 'published')
            ->with('owner')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        $matches = [];

        foreach ($clients as $client) {
            foreach ($properties as $property) {
                if ($sentKeys->has($client->id.':'.$property->id)) {
                    continue;
                }

                $result = $this->matchResult($client, $property, $user);

                if ($result === null) {
                    continue;
                }

                $matches[] = [
                    'client' => $client,
                    'property' => $property,
                    'over_budget_percent' => $result['over_budget_percent'],
                ];
            }
        }

        return $matches;
    }

    /** @param  array<int, string>  $locations */
    private function locationMatches(array $locations, CrmProperty $property): bool
    {
        $city = trim((string) ($property->city ?? ''));
        $address = trim((string) ($property->address ?? ''));
        $haystack = mb_strtolower($city.' '.$address);
        $cityLower = mb_strtolower($city);

        foreach ($locations as $location) {
            $needle = mb_strtolower($location);

            if ($needle === '') {
                continue;
            }

            if (str_contains($haystack, $needle)) {
                return true;
            }

            if ($cityLower !== '' && str_contains($needle, $cityLower)) {
                return true;
            }
        }

        return false;
    }

    private function propertyArea(CrmProperty $property): float
    {
        $isLand = in_array($property->category, self::LAND_CATEGORIES, true);
        $area = $isLand
            ? (float) ($property->land_m2 ?: $property->size_m2)
            : (float) ($property->size_m2 ?: $property->land_m2);

        return $area;
    }
}
