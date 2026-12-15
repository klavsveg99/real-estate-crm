<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\CrmProperty;
use App\Services\Ai\DescriptionGenerator;
use App\Support\PhoneFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

/**
 * "PDF mārketings" - viegla A4 lapas ģeneratora lapa, kas automātiski
 * aizpilda īpašuma datus un attēlus un ļauj tos lejupielādēt kā PDF
 * (html2pdf pēc pieprasījuma) vai izdrukāt.
 *
 * Ārējais generatora rīks neatbalsta datu ievadi, tāpēc šī lapa ir
 * īstā integrācija: visi dati nāk no CRM.
 */
class PropertyMarketingController extends Controller
{
    public function show(Request $request, string $propertySlug): View
    {
        $property = $this->resolveProperty($request, $propertySlug);

        $data = $this->buildViewData($property, '600x267');

        // Embed režīms (PDF pievienošana e-pastam no piedāvājuma popupa)
        // nedrīkst pats sākt AI ģenerēšanu vai mainīt ierakstu.
        if ($request->boolean('embed')) {
            $data['shouldAutoGenerate'] = false;
        }

        return view('marketing.property-flyer', $data + [
            'qrDataUri' => $this->qrDataUri($property),
        ]);
    }

    /**
     * Four-page brochure: cover, description and photos, property details
     * and location, then contact and next steps.
     */
    public function showLong(Request $request, string $propertySlug): View
    {
        $property = $this->resolveProperty($request, $propertySlug);

        return view('marketing.property-brochure', $this->buildViewData($property) + [
            'qrDataUri' => $this->qrDataUri($property),
        ]);
    }

    private function resolveProperty(Request $request, string $propertySlug): CrmProperty
    {
        $property = CrmProperty::query()
            ->where('slug', $propertySlug)
            ->firstOrFail();

        $user = $request->user();
        $publicListing = in_array($property->status, ['published', 'reserved'], true);
        abort_unless(
            $user->can('manage')
                || (int) $property->owner_user_id === (int) $user->id
                || $user->isPhoto()
                || ($publicListing && ! $user->isStudent() && ! $user->isPhoto()),
            403,
        );

        return $property;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildViewData(CrmProperty $property, string $mapSize = '600x340'): array
    {
        // Tikai attēli - galerijā var būt arī cita veida faili.
        $gallery = $property->attachments
            ->where('collection', 'gallery')
            ->filter(fn (Attachment $attachment): bool => str_starts_with((string) $attachment->mime_type, 'image/'))
            ->sortBy('sort_order')
            ->values();

        $images = $gallery
            ->map(fn (Attachment $attachment): ?string => $this->attachmentUrl($attachment))
            ->filter()
            ->values();

        if ($images->isEmpty()) {
            $images = collect($property->image_urls ?? [])
                ->filter(fn ($url): bool => is_string($url) && $url !== '')
                ->map(fn (string $url): string => $this->proxiedUrl($url))
                ->values();
        }

        $agent = $property->owner;
        $priceArea = (int) ($property->size_m2 ?: $property->land_m2);

        return [
            'property' => $property,
            'images' => $images,
            'mapUrl' => $this->staticMapDataUri($property, $mapSize),
            'agent' => $agent,
            'agentName' => $agent?->name,
            'agentRole' => $agent?->position ?: 'Nekustamo īpašumu konsultants',
            'agentPhone' => PhoneFormat::display($agent?->phone) ?: null,
            'agentEmail' => $agent?->email,
            'agentAvatar' => $agent?->avatar_url,
            'listingId' => $property->wp_post_id ? 'ID-'.$property->wp_post_id : 'ID-'.$property->id,
            'pricePerSqm' => ($property->price_eur > 0 && $priceArea > 0)
                ? (int) round((float) $property->price_eur / $priceArea)
                : null,
            'ctaUrl' => $property->public_url,
            'descriptionHtml' => $this->flyerDescriptionHtml($property),
            'hasPdfDescription' => $this->hasPdfDescription($property),
            'shouldAutoGenerate' => $this->shouldAutoGeneratePdfDescription($property),
            'aiEnabled' => DescriptionGenerator::provider() !== null,
            'flyerMaxChars' => DescriptionGenerator::FLYER_MAX_CHARS,
            'aiUrl' => route('properties.marketing.ai', [
                'propertySlug' => $property->slug ?? $property->getKey(),
            ]),
            'pdfSaveUrl' => route('properties.marketing.pdf-description', [
                'propertySlug' => $property->slug ?? $property->getKey(),
            ]),
        ];
    }

    /**
     * Pēc pieprasījuma ģenerē PDF bukleta aprakstu (tikai to), saglabā to
     * `ai_result.pdf` un atgriež gatavu HTML. Izmanto PDF ģeneratora "AI
     * ģenerēt" poga, ja pilnais AI tekstu komplekts vēl nav veidots.
     */
    public function generateAi(Request $request, string $propertySlug): JsonResponse
    {
        $property = CrmProperty::query()
            ->where('slug', $propertySlug)
            ->firstOrFail();

        $user = $request->user();
        abort_unless(
            $user->can('manage') || $property->owner_user_id === $user->id || $user->isPhoto(),
            403,
        );

        abort_if(DescriptionGenerator::provider() === null, 503, 'AI nav konfigurēts.');

        try {
            $html = app(DescriptionGenerator::class)->generateFlyerDescription([
                'title' => $property->title,
                'category' => $property->category,
                'status' => $property->status,
                'price_eur' => (float) $property->price_eur > 0 ? $property->price_eur : null,
                'beds' => $property->beds,
                'baths' => $property->baths,
                'size_m2' => $property->size_m2,
                'land_m2' => $property->land_m2,
                'kadastra_nr' => $property->kadastra_nr,
                'city' => $property->city,
                'address' => $property->address,
            ]);
        } catch (\Throwable $e) {
            report($e);

            $message = $e instanceof \RuntimeException && filled($e->getMessage())
                ? $e->getMessage()
                : 'Apraksta ģenerēšana neizdevās. Mēģiniet vēlreiz.';

            return response()->json(['message' => $message], 500);
        }

        $html = $this->truncateFlyerHtml($this->sanitizeFlyerHtml($html));

        $ai = is_array($property->ai_result) ? $property->ai_result : [];
        $ai['pdf'] = $html;
        // Mērķtiecīgi iestatīts PDF apraksts (arī tukšs) - vairs neizmantojam
        // Facebook/parastā apraksta fallbacku, lai lietotāja izdzēstais teksts
        // paliktu izdzēsts.
        $ai['pdf_set'] = true;
        $property->update(['ai_result' => $ai]);

        return response()->json(['pdf' => $html]);
    }

    /**
     * PDF bukleta apraksta autosaglabāšana no WYSIWYG redaktora. Saglabā tikai
     * attīrītu/ierobežotu HTML; tukšs saturs nozīmē "apraksts izdzēsts".
     */
    public function savePdfDescription(Request $request, string $propertySlug): JsonResponse
    {
        $property = CrmProperty::query()
            ->where('slug', $propertySlug)
            ->firstOrFail();

        $user = $request->user();
        abort_unless(
            $user->can('manage') || $property->owner_user_id === $user->id || $user->isPhoto(),
            403,
        );

        $html = (string) $request->input('html', '');
        $html = $this->truncateFlyerHtml($this->sanitizeFlyerHtml($html));

        $ai = is_array($property->ai_result) ? $property->ai_result : [];
        $ai['pdf'] = $html;
        $ai['pdf_set'] = true;
        $property->update(['ai_result' => $ai]);

        return response()->json(['ok' => true, 'pdf' => $html]);
    }

    private function hasPdfDescription(CrmProperty $property): bool
    {
        $ai = is_array($property->ai_result) ? $property->ai_result : [];

        return trim((string) ($ai['pdf'] ?? '')) !== '';
    }

    /**
     * The PDF description is generated automatically the first time a PDF
     * page is opened, but only when it has never been created or explicitly
     * saved. A cleared-but-saved description stays empty on purpose.
     */
    private function shouldAutoGeneratePdfDescription(CrmProperty $property): bool
    {
        if (DescriptionGenerator::provider() === null) {
            return false;
        }

        $ai = is_array($property->ai_result) ? $property->ai_result : [];

        return trim((string) ($ai['pdf'] ?? '')) === ''
            && ($ai['pdf_set'] ?? false) !== true;
    }

    /**
     * PDF bukleta apraksts: tikai skaidri ģenerētais/rediģētais
     * `ai_result.pdf`. Nav fallbacka uz īpašuma vai Facebook tekstu - tukšs
     * apraksts paliek tukšs, līdz to ģenerē vai ieraksta.
     */
    private function flyerDescriptionHtml(CrmProperty $property): string
    {
        $ai = is_array($property->ai_result) ? $property->ai_result : [];
        $source = trim((string) ($ai['pdf'] ?? ''));

        return $this->truncateFlyerHtml($this->sanitizeFlyerHtml($source));
    }

    /**
     * Atļauj tikai PDF aprakstam paredzētos tagus un noņem visus atribūtus.
     */
    private function sanitizeFlyerHtml(string $html): string
    {
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $html = strip_tags($html, '<p><br><strong><b><em><i><u><ul><ol><li>');
        $html = preg_replace('/<(\w+)\s[^>]*>/', '<$1>', $html) ?? $html;
        $html = str_replace(['<br/>', '<br />'], '<br>', $html);

        return trim($html);
    }

    /**
     * Apgriež HTML līdz noteiktam redzamā teksta rakstzīmju skaitam, saglabājot
     * tagus līdzsvarā (aizver atvērtos p/li/ul).
     */
    private function truncateFlyerHtml(string $html): string
    {
        $max = DescriptionGenerator::FLYER_MAX_CHARS;
        $parts = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $out = '';
        $count = 0;
        $stack = [];
        $selfClosing = ['br'];

        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }

            if ($part[0] === '<') {
                $name = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $part));
                if (! in_array($name, $selfClosing, true)) {
                    if (str_starts_with($part, '</')) {
                        array_pop($stack);
                    } else {
                        $stack[] = $name;
                    }
                }
                $out .= $part;

                continue;
            }

            $remaining = $max - $count;
            if ($remaining <= 0) {
                break;
            }

            $length = mb_strlen($part);
            if ($length <= $remaining) {
                $out .= $part;
                $count += $length;

                continue;
            }

            $sliced = mb_substr($part, 0, $remaining);
            $lastSpace = mb_strrpos($sliced, ' ');
            if ($lastSpace !== false && $lastSpace > 0) {
                $sliced = mb_substr($sliced, 0, $lastSpace);
            }
            $out .= $sliced;
            break;
        }

        foreach (array_reverse($stack) as $tag) {
            $out .= "</{$tag}>";
        }

        return trim($out);
    }

    /** Attēla URL, kas html2canvas var ielādēt bez CORS problēmām (same-origin). */
    private function attachmentUrl(Attachment $attachment): ?string
    {
        if (! $attachment->path) {
            return null;
        }

        if (str_starts_with($attachment->path, 'http://') || str_starts_with($attachment->path, 'https://')) {
            return $this->proxiedUrl($attachment->url);
        }

        return $attachment->cacheBustedUrl();
    }

    /**
     * Ārējos (WordPress) attēlus plūst caur CRM image-proxy, lai tie būtu
     * same-origin un html2canvas tos varētu uzzīmēt PDF.
     */
    private function proxiedUrl(string $url): string
    {
        return route('filament.admin.property.image-proxy', ['url' => $url]);
    }

    /**
     * QR code pointing at the public listing, embedded as a data URI so the
     * brochure PDF always contains it. Hidden when the QR service is down.
     */
    private function qrDataUri(CrmProperty $property): ?string
    {
        $url = (string) $property->public_url;
        if ($url === '') {
            return null;
        }

        try {
            $response = Http::timeout(6)->get('https://api.qrserver.com/v1/create-qr-code/', [
                'size' => '220x220',
                'data' => $url,
                'format' => 'png',
                'margin' => 0,
            ]);
        } catch (\Throwable) {
            return null;
        }

        if (! $response->successful() || ! str_starts_with((string) $response->header('Content-Type'), 'image/')) {
            return null;
        }

        return 'data:'.strtok((string) $response->header('Content-Type'), ';').';base64,'.base64_encode($response->body());
    }

    /**
     * Google Static Maps attēls kā data URI - tā PDF vienmēr satur karti.
     */
    private function staticMapDataUri(CrmProperty $property, string $size): ?string
    {
        $key = (string) config('services.google_maps.key');
        if ($key === '' || blank($property->lat) || blank($property->lng)) {
            return null;
        }

        $center = $property->lat.','.$property->lng;
        $url = 'https://maps.googleapis.com/maps/api/staticmap?'
            .http_build_query([
                'center' => $center,
                'zoom' => 15,
                'size' => $size,
                'scale' => 2,
                'maptype' => 'roadmap',
                'markers' => 'color:0x285854|'.$center,
                'key' => $key,
            ]);

        try {
            $response = Http::timeout(8)->get($url);
        } catch (\Throwable) {
            return null;
        }

        if (! $response->successful() || ! str_starts_with((string) $response->header('Content-Type'), 'image/')) {
            return null;
        }

        return 'data:'.strtok((string) $response->header('Content-Type'), ';').';base64,'.base64_encode($response->body());
    }
}
