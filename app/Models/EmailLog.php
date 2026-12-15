<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One sent outgoing email. Written by EmailSender for every message so the
 * "Sūtīt vēlreiz" confirmations can show the previous email, and so the CRM
 * keeps a lightweight send history.
 */
class EmailLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'from_name', 'to_email', 'subject', 'body',
        'context', 'client_id', 'property_id', 'scraped_listing_id', 'task_id', 'viewing_id',
        'recipient_role', 'attachment_ids', 'attachment_count', 'created_at',
    ];

    protected $casts = [
        'attachment_ids' => 'array',
        'created_at' => 'datetime',
    ];

    /** Saistītais klients (ja e-pasts sūtīts klientam). */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    /** Saistītais īpašums (ja e-pasts sūtīts par īpašumu). */
    public function property(): BelongsTo
    {
        return $this->belongsTo(CrmProperty::class, 'property_id');
    }

    /** Saistītais atrastais objekts (ja e-pasts sūtīts par Meklētāju objektu). */
    public function scrapedListing(): BelongsTo
    {
        return $this->belongsTo(ScrapedListing::class, 'scraped_listing_id');
    }

    /** Tikai automātisko apsveikumu e-pasti. */
    public function scopeGreetings(Builder $query): Builder
    {
        return $query->where('context', 'like', 'greeting%');
    }

    /** Visi nosūtītie piedāvājumi (atrastajiem objektiem, interesentiem un pircēju atbilstībām). */
    public function scopeOffers(Builder $query): Builder
    {
        return $query->whereIn('context', ['scraped_offer', 'property_offer', 'buyer_offer']);
    }

    public static function offerTypeLabel(?string $context): string
    {
        return match ($context) {
            'scraped_offer' => 'Atrastais objekts',
            'buyer_offer' => 'Potenciālais pircējs',
            default => 'Īpašuma interesents',
        };
    }

    public static function lastScrapedOffer(int $listingId): ?self
    {
        return static::query()
            ->where('context', 'scraped_offer')
            ->where('scraped_listing_id', $listingId)
            ->latest('id')
            ->first();
    }

    public static function lastPropertyOffer(int $propertyId, int $clientId): ?self
    {
        return static::query()
            ->where('context', 'property_offer')
            ->where('property_id', $propertyId)
            ->where('client_id', $clientId)
            ->latest('id')
            ->first();
    }

    /** Cilvēkam lasāms apsveikuma veids no context. */
    public static function greetingTypeLabel(?string $context): string
    {
        return match (true) {
            str_starts_with((string) $context, 'greeting_birthday') => 'Dzimšanas diena',
            str_starts_with((string) $context, 'greeting_nameday') => 'Vārda diena',
            default => 'Svētki',
        };
    }

    /** Compact shape used by the resend-confirmation modal in the browser. */
    public function preview(): array
    {
        return [
            'to' => (string) $this->to_email,
            'subject' => (string) $this->subject,
            'content' => self::htmlToText($this->body),
            'sentAt' => $this->created_at?->format('d.m.Y H:i'),
            'attachments' => (int) $this->attachment_count,
        ];
    }

    public static function lastClientThanks(int $propertyId, int $clientId): ?self
    {
        return static::query()
            ->where('context', 'client_thanks')
            ->where('property_id', $propertyId)
            ->where('client_id', $clientId)
            ->latest('id')
            ->first();
    }

    public static function lastTaskNotice(int $taskId, string $role): ?self
    {
        return static::query()
            ->where('context', 'task_notification')
            ->where('task_id', $taskId)
            ->where('recipient_role', $role)
            ->latest('id')
            ->first();
    }

    public static function lastLawyer(int $propertyId): ?self
    {
        return static::query()
            ->where('context', 'lawyer_request')
            ->where('property_id', $propertyId)
            ->latest('id')
            ->first();
    }

    /** The most recent email that included this attachment (any context). */
    public static function lastForAttachment(int $attachmentId): ?self
    {
        return static::query()
            ->where('attachment_ids', 'like', '%"'.$attachmentId.'"%')
            ->latest('id')
            ->first();
    }

    /** Plain-text rendering of stored HTML, safe to show in a preview. */
    public static function htmlToText(?string $html): string
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }

        $text = preg_replace('/<\s*br\s*\/?\s*>/i', "\n", $html) ?? $html;
        $text = preg_replace('/<\s*\/\s*(p|div|li|tr|h[1-6])\s*>/i', "\n", $text) ?? $text;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+\n/", "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }
}
