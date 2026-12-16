<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\BuyerPropertyOffer;
use App\Models\Client;
use App\Models\CrmProperty;
use App\Models\ScrapedListing;
use App\Services\Buyers\BuyerMatcher;
use App\Services\Mail\EmailSender;
use App\Services\Mail\EmailTooLargeException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * "Nosūtīt piedāvājumu" for the two offer sources:
 *  - a found Meklētāji listing (external property),
 *  - the "interesenti" clients associated with a CRM property.
 *
 * Both use the shared EmailSender template; every recipient is sent a
 * separate message so addresses are never exposed to each other.
 */
class OfferEmailController extends Controller
{
    public function sendScraped(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isPhoto() || $user->isStudent()) {
            return response()->json(['message' => 'Nav piekļuves.'], 403);
        }

        $data = Validator::make($request->all(), [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.email' => ['required', 'email'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:100000'],
        ])->validate();

        $ids = collect($data['items'])->pluck('id')->map(fn ($id): int => (int) $id)->unique()->values();

        $listings = ScrapedListing::query()
            ->whereIn('id', $ids)
            ->whereNull('duplicate_of_id')
            ->when(
                ! $user->can('manage'),
                fn ($query) => $query->where('user_id', $user->id),
            )
            ->get()
            ->keyBy('id');

        $missing = $ids->reject(fn (int $id): bool => $listings->has($id));

        if ($missing->isNotEmpty()) {
            return response()->json([
                'message' => 'Daži izvēlētie objekti vairs nav pieejami (ID: '.$missing->implode(', ').').',
            ], 422);
        }

        $sent = 0;
        $failures = [];

        foreach ($data['items'] as $item) {
            $listing = $listings->get((int) $item['id']);

            try {
                app(EmailSender::class)->send(
                    trim((string) $item['email']),
                    trim((string) $data['subject']),
                    (string) $data['body'],
                    fromName: (string) $user->name,
                    context: [
                        'context' => 'scraped_offer',
                        'scraped_listing_id' => $listing->id,
                    ],
                );

                $listing->forceFill(['offer_sent_at' => now()])->save();
                $sent++;
            } catch (\Throwable $e) {
                report($e);
                $failures[] = $item['email'].': '.$e->getMessage();
                Log::warning('Scraped listing offer failed', [
                    'scraped_listing_id' => $listing->id,
                    'to' => $item['email'],
                    'exception' => $e,
                ]);
            }
        }

        if ($sent === 0) {
            return response()->json([
                'message' => 'Piedāvājumu nosūtīt neizdevās. '.implode(' | ', array_slice($failures, 0, 3)),
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'sent' => $sent,
            'failed' => $failures,
            'sentAt' => now()->format('d.m.Y'),
            'message' => $sent.' piedāvājums nosūtīts.'.($failures !== [] ? ' Daži neizdevās: '.implode(' | ', array_slice($failures, 0, 3)) : ''),
        ]);
    }

    public function sendProperty(Request $request, string $propertySlug): JsonResponse
    {
        $property = CrmProperty::query()->where('slug', $propertySlug)->first();

        if (! $property) {
            return response()->json(['message' => 'Īpašums nav atrasts.'], 404);
        }

        $user = $request->user();

        if ($user->isPhoto() || $user->isStudent()) {
            return response()->json(['message' => 'Nav piekļuves.'], 403);
        }

        $canManageProperty = $user->can('manage') || (int) $property->owner_user_id === (int) $user->id;

        $data = Validator::make($request->all(), [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.email' => ['required', 'email'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:100000'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['integer', 'exists:attachments,id'],
        ])->validate();

        $clientIds = collect($data['items'])->pluck('id')->map(fn ($id): int => (int) $id)->unique()->values();

        $interestedIds = $property->clients()
            ->wherePivot('relation', 'interested')
            ->whereIn('clients.id', $clientIds)
            ->pluck('clients.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $matcher = app(BuyerMatcher::class);
        $clients = Client::query()->whereIn('id', $clientIds)->get()->keyBy('id');
        $allowed = [];

        foreach ($clients as $client) {
            $isInterested = in_array((int) $client->id, $interestedIds, true);
            $match = $isInterested ? null : $matcher->matchResult($client, $property, $user);

            if (! $isInterested && $match === null) {
                continue;
            }

            $allowed[(int) $client->id] = [
                'client' => $client,
                'buyer_match' => ! $isInterested,
            ];
        }

        $missing = $clientIds->reject(fn (int $id): bool => isset($allowed[$id]));

        if ($missing->isNotEmpty()) {
            return response()->json([
                'message' => 'Piedāvājumu var sūtīt tikai šī īpašuma interesentiem vai atbilstošiem pircējiem. Nav atrasti: '.$missing->implode(', ').'.',
            ], 422);
        }

        if (! $canManageProperty) {
            $hasOwnBuyerMatch = collect($allowed)->contains(
                fn (array $entry): bool => $entry['buyer_match']
                    && (int) $entry['client']->owner_user_id === (int) $user->id,
            );

            if (! $hasOwnBuyerMatch) {
                return response()->json(['message' => 'Nav piekļuves.'], 403);
            }
        }

        $attachmentIds = collect($data['attachments'] ?? [])
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();

        $attachments = $attachmentIds->isEmpty()
            ? collect()
            : Attachment::query()
                ->whereIn('id', $attachmentIds)
                ->where(function ($query) use ($property, $clientIds): void {
                    $query->where(fn ($q) => $q
                        ->where('attachable_type', CrmProperty::class)
                        ->where('attachable_id', $property->id))
                        ->orWhere(fn ($q) => $q
                            ->where('attachable_type', Client::class)
                            ->whereIn('attachable_id', $clientIds->all()));
                })
                ->orderBy('sort_order')
                ->get();

        if ($attachments->count() !== $attachmentIds->count()) {
            return response()->json(['message' => 'Daži pielikumi nav atrasti šim īpašumam.'], 422);
        }

        $sent = 0;
        $failures = [];

        foreach ($data['items'] as $item) {
            $entry = $allowed[(int) $item['id']] ?? null;

            if (! $entry) {
                continue;
            }

            /** @var Client $client */
            $client = $entry['client'];
            $isBuyerMatch = (bool) $entry['buyer_match'];

            try {
                app(EmailSender::class)->send(
                    trim((string) $item['email']),
                    trim((string) $data['subject']),
                    (string) $data['body'],
                    $attachments,
                    fromName: (string) $user->name,
                    context: [
                        'context' => $isBuyerMatch ? 'buyer_offer' : 'property_offer',
                        'property_id' => $property->id,
                        'client_id' => $client->id,
                        'attachment_ids' => $attachments->pluck('id')->all(),
                    ],
                );

                if ($isBuyerMatch) {
                    $offer = BuyerPropertyOffer::query()->firstOrNew([
                        'client_id' => $client->id,
                        'crm_property_id' => $property->id,
                    ]);
                    $offer->user_id = $user->id;
                    $offer->sent_at = now();
                    $offer->sent_count = (int) ($offer->sent_count ?? 0) + 1;
                    $offer->save();
                }

                $sent++;
            } catch (EmailTooLargeException $e) {
                $failures[] = $item['email'].': '.$e->userMessage();
            } catch (\Throwable $e) {
                report($e);
                $failures[] = $item['email'].': '.$e->getMessage();
                Log::warning('Property offer failed', [
                    'property_id' => $property->id,
                    'client_id' => $client->id,
                    'to' => $item['email'],
                    'exception' => $e,
                ]);
            }
        }

        if ($sent === 0) {
            return response()->json([
                'message' => 'Piedāvājumu nosūtīt neizdevās. '.implode(' | ', array_slice($failures, 0, 3)),
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'sent' => $sent,
            'failed' => $failures,
            'sentAt' => now()->format('d.m.Y'),
            'message' => $sent.' piedāvājums nosūtīts.'.($failures !== [] ? ' Daži neizdevās: '.implode(' | ', array_slice($failures, 0, 3)) : ''),
        ]);
    }
}
