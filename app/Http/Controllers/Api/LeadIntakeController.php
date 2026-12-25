<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\NotifyWpformEntry;
use App\Models\CrmProperty;
use App\Models\WpformEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Public lead intake for the external website frontend: valuation requests
 * and buyer enquiries arrive here cross-origin as JSON and land in the
 * "Pieteikumi" inbox (wpform_entries) with an email notification.
 */
class LeadIntakeController extends Controller
{
    private const LOCALES = ['lv', 'en', 'ru', 'de'];

    /**
     * Country dial codes and the national number length each one accepts,
     * for the form's prefix selector and its validation. Keep in step with
     * the frontend's phonePrefixes list.
     */
    private const PHONE_PREFIXES = [
        'LV' => ['dial' => '371', 'min' => 8, 'max' => 8],
        'AT' => ['dial' => '43', 'min' => 8, 'max' => 11],
        'BE' => ['dial' => '32', 'min' => 8, 'max' => 9],
        'BY' => ['dial' => '375', 'min' => 9, 'max' => 9],
        'CH' => ['dial' => '41', 'min' => 9, 'max' => 9],
        'CZ' => ['dial' => '420', 'min' => 9, 'max' => 9],
        'DE' => ['dial' => '49', 'min' => 6, 'max' => 11],
        'DK' => ['dial' => '45', 'min' => 8, 'max' => 8],
        'EE' => ['dial' => '372', 'min' => 7, 'max' => 8],
        'ES' => ['dial' => '34', 'min' => 9, 'max' => 9],
        'FI' => ['dial' => '358', 'min' => 6, 'max' => 12],
        'FR' => ['dial' => '33', 'min' => 9, 'max' => 9],
        'GB' => ['dial' => '44', 'min' => 9, 'max' => 10],
        'IE' => ['dial' => '353', 'min' => 7, 'max' => 9],
        'IT' => ['dial' => '39', 'min' => 8, 'max' => 11],
        'LT' => ['dial' => '370', 'min' => 8, 'max' => 8],
        'NL' => ['dial' => '31', 'min' => 9, 'max' => 9],
        'NO' => ['dial' => '47', 'min' => 8, 'max' => 8],
        'PL' => ['dial' => '48', 'min' => 9, 'max' => 9],
        'PT' => ['dial' => '351', 'min' => 9, 'max' => 9],
        'RU' => ['dial' => '7', 'min' => 10, 'max' => 10],
        'SE' => ['dial' => '46', 'min' => 7, 'max' => 10],
        'UA' => ['dial' => '380', 'min' => 9, 'max' => 9],
        'US' => ['dial' => '1', 'min' => 10, 'max' => 10],
    ];

    private const MESSAGES = [
        'lv' => ['phone' => 'Ievadiet derīgu tālruņa numuru.', 'captcha' => 'Drošības pārbaude neizdevās. Lūdzu, mēģiniet vēlreiz.'],
        'en' => ['phone' => 'Enter a valid phone number.', 'captcha' => 'The security check failed. Please try again.'],
        'ru' => ['phone' => 'Введите корректный номер телефона.', 'captcha' => 'Проверка безопасности не удалась. Попробуйте ещё раз.'],
        'de' => ['phone' => 'Bitte eine gültige Telefonnummer eingeben.', 'captcha' => 'Die Sicherheitsprüfung ist fehlgeschlagen. Bitte versuchen Sie es erneut.'],
    ];

    /**
     * Valuation/contact form from the public frontend. Cross-origin JSON
     * with reCAPTCHA (validation failures come back as 422).
     */
    public function storeApi(Request $request): JsonResponse
    {
        $this->createEntry($request, $this->locale($request));

        return response()->json(['ok' => true], 201);
    }

    /**
     * Buyer's enquiry about one listing, sent from the property page popup.
     * Kept apart from the valuation form because the fields a buyer fills in
     * are different from the ones a seller does.
     */
    public function storeEnquiryApi(Request $request): JsonResponse
    {
        $this->createEnquiry($request, $this->locale($request));

        return response()->json(['ok' => true], 201);
    }

    private function locale(Request $request): string
    {
        return in_array($request->input('locale'), self::LOCALES, true)
            ? (string) $request->input('locale')
            : 'lv';
    }

    private function createEntry(Request $request, string $locale): void
    {
        // Honeypot: a filled "website" field is a bot. Pretend it worked so the
        // bot does not learn it was rejected.
        if ($request->filled('website')) {
            return;
        }

        $prefixes = self::PHONE_PREFIXES;

        $types = [
            'apartment' => 'Dzīvoklis',
            'house' => 'Māja',
            'land' => 'Zeme',
            'forest' => 'Mežs',
            'commercial' => 'Komerciāls īpašums',
        ];

        $data = $request->validate([
            'property_type' => ['required', 'string', Rule::in(array_keys($types))],
            'area' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'cadastre' => ['required', 'string', 'max:100'],
            'desired_price' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'urgent' => ['nullable', 'boolean'],
            'name' => ['required', 'string', 'max:255'],
            'phone_prefix' => ['required', 'string', Rule::in(array_keys($prefixes))],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:0'],
        ]);

        $phone = $this->phoneNumber($data, $prefixes, $locale);

        if (! $this->recaptchaPasses($request)) {
            throw ValidationException::withMessages(['recaptcha_token' => self::MESSAGES[$locale]['captcha']]);
        }

        $fields = [
            ['id' => 1, 'name' => 'Īpašuma veids', 'type' => 'select', 'value' => $types[$data['property_type']]],
            ['id' => 2, 'name' => 'Platība', 'type' => 'text', 'value' => (string) $data['area']],
            ['id' => 3, 'name' => 'Atrašanās vieta', 'type' => 'text', 'value' => $data['location']],
            ['id' => 4, 'name' => 'Īpašuma apraksts', 'type' => 'textarea', 'value' => $data['description']],
            ['id' => 5, 'name' => 'Kadastra numurs', 'type' => 'text', 'value' => $data['cadastre']],
            ['id' => 6, 'name' => 'Vēlamā cena par īpašumu', 'type' => 'text', 'value' => $data['desired_price'] ?? ''],
            ['id' => 7, 'name' => 'Vēlos pārdot steidzami', 'type' => 'checkbox', 'value' => ($data['urgent'] ?? false) ? 'Jā' : 'Nē'],
            ['id' => 8, 'name' => 'Jūsu vārds', 'type' => 'text', 'value' => $data['name']],
            ['id' => 9, 'name' => 'Telefona numurs', 'type' => 'tel', 'value' => $phone],
            ['id' => 10, 'name' => 'E-pasts', 'type' => 'email', 'value' => $data['email']],
            ['id' => 11, 'name' => 'Papildu piezīmes', 'type' => 'textarea', 'value' => $data['comment'] ?? ''],
            ['id' => 12, 'name' => 'Privātuma politika', 'type' => 'checkbox', 'value' => 'Piekritu'],
        ];

        $entry = WpformEntry::query()->create([
            'external_id' => 'site:'.Str::uuid(),
            'entry_id' => (int) floor(microtime(true) * 1000),
            'form_id' => 0,
            'form_name' => WpformEntry::FORM_MAIN,
            'status' => 'new',
            'viewed' => false,
            'starred' => false,
            'ip_address' => $request->ip(),
            'fields' => $fields,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        NotifyWpformEntry::dispatch($entry->id);
    }

    private function createEnquiry(Request $request, string $locale): void
    {
        if ($request->filled('website')) {
            return;
        }

        $prefixes = self::PHONE_PREFIXES;

        $data = $request->validate([
            'property_slug' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'phone_prefix' => ['required', 'string', Rule::in(array_keys($prefixes))],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:0'],
        ]);

        $phone = $this->phoneNumber($data, $prefixes, $locale);

        if (! $this->recaptchaPasses($request)) {
            throw ValidationException::withMessages(['recaptcha_token' => self::MESSAGES[$locale]['captcha']]);
        }

        $property = CrmProperty::query()
            ->with('owner')
            ->where('slug', $data['property_slug'])
            ->first();

        $fields = [
            ['id' => 1, 'name' => 'Īpašums', 'type' => 'text', 'value' => (string) ($property?->title ?? $data['property_slug'])],
            ['id' => 2, 'name' => 'Īpašuma saite', 'type' => 'text', 'value' => rtrim((string) config('wp-bridge.public_url'), '/').'/ipasums/'.$data['property_slug'].'/'],
            ['id' => 3, 'name' => 'Aģents', 'type' => 'text', 'value' => (string) ($property?->owner?->name ?? '')],
            ['id' => 4, 'name' => 'Jūsu vārds', 'type' => 'text', 'value' => $data['name']],
            ['id' => 5, 'name' => 'Telefona numurs', 'type' => 'tel', 'value' => $phone],
            ['id' => 6, 'name' => 'E-pasts', 'type' => 'email', 'value' => $data['email']],
            ['id' => 7, 'name' => 'Ziņa', 'type' => 'textarea', 'value' => $data['message'] ?? ''],
            ['id' => 8, 'name' => 'Privātuma politika', 'type' => 'checkbox', 'value' => 'Piekritu'],
        ];

        $entry = WpformEntry::query()->create([
            'external_id' => 'site:'.Str::uuid(),
            'entry_id' => (int) floor(microtime(true) * 1000),
            'form_id' => 0,
            'form_name' => WpformEntry::FORM_PROPERTY,
            'status' => 'new',
            'viewed' => false,
            'starred' => false,
            'ip_address' => $request->ip(),
            'fields' => $fields,
            'property_id' => $property?->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        NotifyWpformEntry::dispatch($entry->id);
    }

    /**
     * The national number has to be as long as the chosen country's numbers
     * are, otherwise the country code is what is wrong, not the number.
     */
    private function phoneNumber(array $data, array $prefixes, string $locale): string
    {
        $rule = $prefixes[$data['phone_prefix']];
        $digits = (string) preg_replace('/\D/', '', $data['phone']);
        if (strlen($digits) < $rule['min'] || strlen($digits) > $rule['max']) {
            throw ValidationException::withMessages(['phone' => self::MESSAGES[$locale]['phone']]);
        }

        return '+'.$rule['dial'].' '.$digits;
    }

    /**
     * reCAPTCHA v3. Without a configured secret the check is skipped rather than
     * failed, so environments that do not carry the keys keep a working form.
     */
    private function recaptchaPasses(Request $request): bool
    {
        $secret = (string) config('services.recaptcha.secret');
        if ($secret === '') {
            return true;
        }

        $token = (string) $request->input('recaptcha_token');
        if ($token === '') {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(6)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $request->ip(),
            ]);
        } catch (Throwable) {
            return false;
        }

        if (! $response->successful()) {
            return false;
        }

        $result = $response->json();
        $action = (string) config('services.recaptcha.action', 'valuation');

        return ($result['success'] ?? false) === true
            && ($result['action'] ?? $action) === $action
            && (float) ($result['score'] ?? 0) >= (float) config('services.recaptcha.threshold', 0.5);
    }
}
