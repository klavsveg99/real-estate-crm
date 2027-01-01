<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\AgentReports\AgentReportingService;
use App\Services\AuditLogger;
use App\Services\Clients\ClientStatusSync;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CrmProperty extends Model
{
    public const STATUSES = [
        'draft' => 'Melnraksts',
        'published' => 'Pārdošanā',
        'reserved' => 'Rezervēts',
        'sold' => 'Pārdots',
        'deleted' => 'Dzēsts',
    ];

    public const CATEGORIES = [
        'Dzīvoklis' => 'Dzīvoklis',
        'Māja' => 'Māja',
        'Zeme' => 'Zeme',
        'Komerciāls' => 'Komerciāls',
        'Mežs' => 'Mežs',
        'Lauksaimniecības zeme' => 'Lauksaimniecības zeme',
        'Attīstības objekts' => 'Attīstības objekts',
    ];

    public const LEAD_SOURCES = [
        'internal' => 'Iekšējais',
        'external' => 'Ārējais',
    ];

    /** Sadarbības līguma periodi (mēnešos). */
    public const PARTNERSHIP_PERIODS = [
        3 => '3 mēneši',
        6 => '6 mēneši',
        9 => '9 mēneši',
        12 => '12 mēneši',
    ];

    /** Cik dienas bez cenas/statusa izmaiņām pirms brīdinājuma. */
    public const STALE_AFTER_DAYS = 45;

    protected $fillable = [
        'wp_post_id', 'title', 'slug', 'description', 'image_urls', 'price_cents', 'price_eur',
        'currency', 'category', 'status', 'is_featured', 'sale_started_at', 'partnership_months',
        'price_status_changed_at', 'stale_notice_dismissed_at',
        'lead_source', 'lead_source_name', 'lead_source_commission', 'beds', 'baths',
        'size_m2', 'land_m2', 'kadastra_nr', 'city', 'address', 'zip',
        'lat', 'lng', 'owner_user_id', 'sort_order',
        'final_price_eur', 'commission_eur', 'agent_commission_percent', 'sold_at', 'commission_received_at',
        'ai_notes', 'ai_result', 'legal_data',
    ];

    protected $casts = [
        'price_cents' => 'integer',
        'price_eur' => 'decimal:2',
        'final_price_eur' => 'decimal:2',
        'commission_eur' => 'decimal:2',
        'agent_commission_percent' => 'decimal:2',
        'lead_source_commission' => 'decimal:2',
        'sold_at' => 'datetime',
        'commission_received_at' => 'date',
        'sale_started_at' => 'date',
        'partnership_months' => 'integer',
        'price_status_changed_at' => 'datetime',
        'stale_notice_dismissed_at' => 'datetime',
        'image_urls' => 'array',
        'is_featured' => 'boolean',
        'beds' => 'integer',
        'baths' => 'integer',
        'size_m2' => 'integer',
        'land_m2' => 'integer',
        'lat' => 'decimal:7',
        'lng' => 'decimal:7',
        'sort_order' => 'integer',
        'ai_notes' => 'array',
        'ai_result' => 'array',
        'legal_data' => 'array',
    ];

    public function getRouteKeyName(): string
    {
        // Admin URL izmanto slug: /properties/{slug}/edit
        return 'slug';
    }

    protected static function booted(): void
    {
        static::saving(function (self $property) {
            // Kategorija ir obligāta jaunam īpašumam un arī tad, ja to
            // mēģina notīrīt esošam. Citas atjaunināšanas (statuss, cena,
            // AI rezultāts) vecākiem ierakstiem paliek iespējamas.
            if ((! $property->exists || $property->isDirty('category')) && blank($property->category)) {
                throw ValidationException::withMessages([
                    'data.category' => 'Kategorija ir obligāts lauks.',
                ]);
            }

            // Cena pēc noklusējuma 0 (shēma price_eur NOT NULL) - pretējā
            // gadījumā "Cena (€)" tukšā forma izmet SQL 500, nevis validāciju.
            if ($property->price_eur === null) {
                $property->price_eur = 0;
            }
            // Slug ir obligāts maršrutēšanai - ģenerējam no nosaukuma un
            // atjaunojam, kad nosaukums mainās, lai permalinki vienmēr
            // atspoguļo titulu.
            if (
                (empty($property->slug) || $property->isDirty('title'))
                && filled($property->title)
            ) {
                $base = Str::slug((string) $property->title) ?: 'ipasums';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->whereKeyNot($property->getKey() ?? 0)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $property->slug = $slug;
            }
            if ($property->isDirty('status')) {
                if ($property->status === 'sold') {
                    // Pārdots → pārdošanas datums ir brīdis, kad statuss
                    // mainīts (atkārtoti pārdodot, datums tiek atjaunots).
                    $property->sold_at = now();
                } else {
                    // Statuss mainīts prom no "Pārdots" - noņemam pārdošanas
                    // datumu, lai īpašums vairs neparādās pārdošanas
                    // statistikā un "Ātrākais pārdošanas cikls" kategorijā.
                    $property->sold_at = null;
                    $property->commission_received_at = null;
                }
            }

            if ($property->status === 'sold') {
                // Komisijas saņemšanas datums obligāti jābūt aizpildītam.
                // Ja to neievadīja, noklusējums ir pārdošanas datums.
                if (blank($property->commission_received_at)) {
                    $property->commission_received_at = ($property->sold_at ?? now())->toDateString();
                }

                // Aģenta daļu nodrošina pārdošanas brīdī vai mainoties
                // komisijas saņemšanas datumam vai atbildīgajam aģentam.
                $shareChanged = $property->isDirty('status')
                    || $property->isDirty('commission_received_at')
                    || $property->isDirty('owner_user_id');

                if ($property->owner_user_id && ($shareChanged || blank($property->agent_commission_percent))) {
                    $owner = User::find($property->owner_user_id);

                    if ($owner) {
                        $property->agent_commission_percent = app(AgentReportingService::class)
                            ->effectivePercentFor($owner, $property->commission_received_at);
                    }
                }
            }
            // Cena vai statuss mainīts → atiestata 45 dienu atgādinājuma
            // pārskatu un jau aizvērto paziņojumu.
            if (empty($property->price_status_changed_at) || $property->isDirty('price_eur') || $property->isDirty('status')) {
                $property->price_status_changed_at = now();
                if ($property->exists) {
                    $property->stale_notice_dismissed_at = null;
                }
            }
        });

        static::created(fn (self $p) => app(AuditLogger::class)->log('create', 'crm_property', $p->id, null, $p->toArray()));

        static::updated(function (self $p) {
            $changes = $p->getChanges();
            $meaningful = array_diff_key($changes, ['updated_at' => true]);
            if ($meaningful === []) {
                return;
            }
            app(AuditLogger::class)->log('update', 'crm_property', $p->id, array_intersect_key($p->getOriginal(), $changes), $changes);
        });

        static::deleted(fn (self $p) => app(AuditLogger::class)->log('delete', 'crm_property', $p->id, $p->toArray(), null));

        // Kad darījums tiek noslēgts (vai atsaukts), pārklasificējam
        // piesaistītos klientus ("Laimīgs" ↔ "Aktīvs").
        static::saved(function (self $property): void {
            if ($property->wasChanged('status')) {
                app(ClientStatusSync::class)->syncProperty($property);
            }
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function clients(): BelongsToMany
    {
        return $this->belongsToMany(Client::class, 'client_crm_properties', 'crm_property_id', 'client_id')
            ->using(ClientCrmProperty::class)
            ->withPivot('relation', 'notes_md')
            ->withTimestamps();
    }

    /** Vai īpašumam ir piesaistīts pārdevējs. */
    public function hasSeller(): bool
    {
        return $this->clients()->wherePivot('relation', 'seller')->exists();
    }

    /** Vai īpašumam ir piesaistīts pircējs. */
    public function hasBuyer(): bool
    {
        return $this->clients()->wherePivot('relation', 'buyer')->exists();
    }

    /**
     * Kad šim klientam par šo īpašumu pēdējo reizi nosūtīts e-pasts
     * ("Paldies par sadarbību"). Datus ņemam no darbību žurnāla.
     */
    public function clientEmailSentAt(int $clientId): ?Carbon
    {
        return Activity::query()
            ->where('type', 'client_email_sent')
            ->where('property_id', $this->id)
            ->where('client_id', $clientId)
            ->latest('created_at')
            ->first()?->created_at;
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderBy('sort_order');
    }

    public function descriptionRevisions(): HasMany
    {
        return $this->hasMany(CrmPropertyDescriptionRevision::class);
    }

    public function buyerOffers(): HasMany
    {
        return $this->hasMany(BuyerPropertyOffer::class, 'crm_property_id');
    }

    public function lawyerRequests(): HasMany
    {
        return $this->hasMany(LawyerRequest::class)->orderByDesc('created_at');
    }

    public function getPriceDisplayAttribute(): string
    {
        if ($this->price_eur <= 0) {
            return 'Cena pēc pieprasījuma';
        }

        return number_format((float) $this->price_eur, 0, '.', ' ').' €';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getLeadSourceLabelAttribute(): string
    {
        return self::LEAD_SOURCES[$this->lead_source] ?? ($this->lead_source ?? '-');
    }

    public function getSelectionLabelAttribute(): string
    {
        $parts = [$this->title];
        if ($this->city) {
            $parts[] = $this->city;
        }
        if ($this->kadastra_nr) {
            $parts[] = $this->kadastra_nr;
        }

        return implode(' - ', $parts);
    }

    public function getPublicUrlAttribute(): string
    {
        // The public frontend is a separate app; its listing URL is
        // /ipasums/<slug>/ regardless of wp_post_id.
        $base = rtrim((string) config('wp-bridge.public_url'), '/');

        return $base.'/ipasums/'.($this->slug ?: $this->id).'/';
    }

    /** Whether the public site shows this property at all. */
    public function isPubliclyListed(): bool
    {
        return in_array($this->status, ['published', 'reserved'], true);
    }

    public function getCommissionPercentAttribute(): ?float
    {
        $final = (float) ($this->final_price_eur ?? 0);
        $comm = (float) ($this->commission_eur ?? 0);

        if ($final <= 0 || $comm <= 0) {
            return null;
        }

        return round($comm / $final * 100, 2);
    }

    /** Vai šis pārdotais objekts pārspēja aģenta iepriekšējo cenas rekordu. */
    public function isNewPriceRecord(): bool
    {
        if ($this->status !== 'sold' || ! $this->owner_user_id || (float) $this->final_price_eur <= 0) {
            return false;
        }

        $previousMax = (float) static::query()
            ->where('owner_user_id', $this->owner_user_id)
            ->where('status', 'sold')
            ->whereKeyNot($this->getKey())
            ->whereNotNull('final_price_eur')
            ->max('final_price_eur');

        return $previousMax > 0 && (float) $this->final_price_eur > $previousMax;
    }

    public function getPartnershipLabelAttribute(): string
    {
        return self::PARTNERSHIP_PERIODS[$this->partnership_months] ?? '-';
    }

    /**
     * Aktīvs (nav melnraksts/pārdots/dzēsts) īpašums, kura cena un statuss nav
     * mainīti vismaz STALE_AFTER_DAYS dienas.
     */
    public function isPriceStatusStale(): bool
    {
        if (in_array($this->status, ['draft', 'sold', 'deleted'], true)) {
            return false;
        }

        $since = $this->price_status_changed_at ?? $this->updated_at;

        return $since !== null && $since->lte(now()->subDays(self::STALE_AFTER_DAYS));
    }

    public function daysWithoutPriceStatusChange(): int
    {
        $since = $this->price_status_changed_at ?? $this->updated_at;

        return $since ? (int) $since->startOfDay()->diffInDays(now()->startOfDay()) : 0;
    }

    /** Īpašumi, kam jāparādās 45 dienu brīdinājumā. */
    public function scopePriceStatusStale(Builder $query): Builder
    {
        return $query
            ->whereNotIn('status', ['draft', 'sold', 'deleted'])
            ->where(function ($q): void {
                $q->where('price_status_changed_at', '<=', now()->subDays(self::STALE_AFTER_DAYS))
                    ->orWhere(function ($q2): void {
                        $q2->whereNull('price_status_changed_at')
                            ->where('updated_at', '<=', now()->subDays(self::STALE_AFTER_DAYS));
                    });
            });
    }

    public function toWpPayload(): array
    {
        $agent = null;
        if ($this->owner) {
            $agent = [
                'id' => $this->owner->id,
                'name' => $this->owner->name,
                'email' => $this->owner->email,
            ];
        }

        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'price' => (float) $this->price_eur,
            'currency' => $this->currency,
            'category' => $this->category,
            'status' => $this->status,
            'beds' => $this->beds,
            'baths' => $this->baths,
            'size_m2' => $this->size_m2,
            'land_m2' => $this->land_m2,
            'kadastra_nr' => $this->kadastra_nr,
            'city' => $this->city,
            'address' => $this->address,
            'zip' => $this->zip,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'crm_id' => $this->id,
            'sort_order' => $this->sort_order ?? $this->id,
            'agent' => $agent,
            // Tikai galerijas pielikumi (Attachments) - tie ir vienīgā CRM
            // galerija. Vecais image_urls lauks ir mantojums no WP importa un
            // nav redzams CRM galerijā, tāpēc to vairs nesūtām uz WP; citādi
            // priekšpusē parādījās bildes, kas nav CRM galerijā.
            'attachments' => $this->attachments->sortBy('sort_order')->values()->map(fn (Attachment $attachment) => [
                'url' => $attachment->url,
                'name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'size' => (int) $attachment->size,
                'sort_order' => $attachment->sort_order,
            ])->values()->all(),
        ];
    }
}
