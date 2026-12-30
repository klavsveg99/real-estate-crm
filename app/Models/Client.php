<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class Client extends Model
{
    use HasSlug;
    use SoftDeletes;

    protected $fillable = [
        'name', 'person_type', 'legal_representative', 'contact_person',
        'phone', 'email', 'personas_kods', 'birth_date', 'birthday_greeted_at',
        'address', 'bank_account', 'source', 'status', 'follow_up_at', 'follow_up_note',
        'gdpr_consent_at', 'greetings_enabled',
        'gdpr_erased_at', 'notes_md', 'owner_user_id', 'created_by_user_id',
        'buyer_property_types', 'buyer_locations', 'buyer_budget_min', 'buyer_budget_max',
        'buyer_area_min', 'buyer_area_max', 'buyer_bank_financing', 'buyer_bank_approved',
        'buyer_extra_wishes', 'buyer_status', 'buyer_consent_at',
    ];

    /** Pircēja statuss atbilstības meklēšanai. */
    public const BUYER_STATUSES = [
        'active' => 'Aktīvs',
        'paused' => 'Pauzē',
        'purchased' => 'Nopircis',
        'inactive' => 'Neaktuāls',
    ];

    /** Personas veids darījumā. */
    public const PERSON_TYPES = [
        'fiziska' => 'Fiziska persona',
        'juridiska' => 'Juridiskā persona',
    ];

    /** Klienta statuss: parasts klients, līds vai noslēgta darījuma klients. */
    public const STATUSES = [
        'active' => 'Aktīvs',
        'lead' => 'Līds',
        'laimigs' => 'Laimīgs',
    ];

    /** "Avots (kā uzzināja)" vērtības - vienā vietā formai un validācijai. */
    public const SOURCES = [
        'Tīmekļa vietne' => 'Tīmekļa vietne',
        'Sociālie tīkli' => 'Sociālie tīkli',
        'Facebook' => 'Facebook',
        'Instagram' => 'Instagram',
        'Google' => 'Google',
        'Ieteikums' => 'Ieteikums',
        'Sludinājums' => 'Sludinājums (ss.lv u.c.)',
        'Atgriešanās' => 'Atgriešanās (esošs klients)',
        'Cits' => 'Cits',
    ];

    /** Vecās avotu vērtības, kas vēl var būt saglabātas datos. */
    private const LEGACY_SOURCES = [
        'WP forma' => 'Tīmekļa vietne',
        'wp forma' => 'Tīmekļa vietne',
        'Mājaslapa' => 'Tīmekļa vietne',
        'mājaslapa' => 'Tīmekļa vietne',
    ];

    /**
     * Options for the "Avots" Select. The record's stored value is always
     * included, so an old/deprecated value can never make the edit form
     * unsavable before it is normalized.
     *
     * @return array<string, string>
     */
    public static function sourceOptions(?string $current = null): array
    {
        $options = self::SOURCES;

        if (filled($current)) {
            $current = (string) $current;

            if (! array_key_exists($current, $options) && ! str_starts_with($current, 'Cits:')) {
                $options[$current] = $current;
            }
        }

        return $options;
    }

    /**
     * Split a stored value into the form's select value and "Cits" detail.
     *
     * @return array{0: ?string, 1: ?string}
     */
    public static function sourceForForm(?string $source): array
    {
        $source = is_string($source) ? trim($source) : null;

        if (blank($source)) {
            return [null, null];
        }

        if (str_starts_with($source, 'Cits:')) {
            return ['Cits', trim(mb_substr($source, 5))];
        }

        if (array_key_exists($source, self::SOURCES)) {
            return [$source, null];
        }

        $mapped = self::LEGACY_SOURCES[$source] ?? null;

        if ($mapped !== null) {
            return [$mapped, null];
        }

        // Unknown legacy value: keep the text under "Cits" rather than
        // discarding it or blocking the save.
        return ['Cits', $source];
    }

    /** Value stored in the source column from the two form fields. */
    public static function normalizeSourceValue(mixed $source, mixed $other): ?string
    {
        $source = is_string($source) ? trim($source) : null;

        if (blank($source)) {
            return null;
        }

        if ($source === 'Cits') {
            $other = is_string($other) ? trim($other) : '';

            return $other !== '' ? 'Cits: '.$other : 'Cits';
        }

        if (str_starts_with($source, 'Cits:')) {
            return $source;
        }

        if (array_key_exists($source, self::SOURCES)) {
            return $source;
        }

        return 'Cits: '.$source;
    }

    public function scopeLeads(Builder $query): Builder
    {
        return $query->where('status', 'lead');
    }

    public function isLead(): bool
    {
        return $this->status === 'lead';
    }

    public function isLaimigs(): bool
    {
        return $this->status === 'laimigs';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ($this->status ?? '-');
    }

    protected $with = ['attachments'];

    protected $casts = [
        'gdpr_consent_at' => 'datetime',
        'greetings_enabled' => 'boolean',
        'gdpr_erased_at' => 'datetime',
        'birth_date' => 'date',
        'birthday_greeted_at' => 'date',
        'follow_up_at' => 'date',
        'legal_representative' => 'array',
        'contact_person' => 'array',
        'buyer_property_types' => 'array',
        'buyer_locations' => 'array',
        'buyer_budget_min' => 'decimal:2',
        'buyer_budget_max' => 'decimal:2',
        'buyer_area_min' => 'decimal:2',
        'buyer_area_max' => 'decimal:2',
        'buyer_bank_financing' => 'boolean',
        'buyer_bank_approved' => 'boolean',
        'buyer_consent_at' => 'datetime',
    ];

    /** Vai klientam ir aizpildītas pircēja preferences (būtiskākie lauki). */
    public function hasBuyerPreferences(): bool
    {
        return filled($this->buyer_property_types)
            || filled($this->buyer_locations)
            || filled($this->buyer_budget_min)
            || filled($this->buyer_budget_max)
            || filled($this->buyer_area_min)
            || filled($this->buyer_area_max)
            || filled($this->buyer_extra_wishes)
            || filled($this->buyer_status);
    }

    public function isActiveBuyer(): bool
    {
        return $this->buyer_status === 'active';
    }

    public function getBuyerStatusLabelAttribute(): ?string
    {
        return $this->buyer_status ? (self::BUYER_STATUSES[$this->buyer_status] ?? $this->buyer_status) : null;
    }

    /** Vai klients darījumā ir juridiska persona (SIA u.c.). */
    public function isLegalPerson(): bool
    {
        return $this->person_type === 'juridiska';
    }

    // Vārds tiek normalizēts: tikai pirmie burti lielie
    // ("VINETA IVANOVA" → "Vineta Ivanova"). Juridisko personu nosaukumus
    // (piem. "SIA ABC") nemainām, jo MB_CASE_TITLE tos sabojā ("Sia Abc").
    protected function name(): Attribute
    {
        return Attribute::set(function ($value): ?string {
            if (! filled($value)) {
                return $value;
            }

            $value = trim((string) $value);

            // Juridiskā persona vai nosaukums ar uzņēmuma formas saīsinājumu
            // (SIA, AS, IK u.c.) paliek lietotāja ievadītajā formā.
            if (($this->attributes['person_type'] ?? null) === 'juridiska'
                || preg_match('/^(sia|as|ik|iu|zs|ps|vas)\b/iu', $value)) {
                return $value;
            }

            return mb_convert_case($value, MB_CASE_TITLE, 'UTF-8');
        });
    }

    /**
     * Latvijas personas kods DDMMYY-XXXXX; 7. cipars norāda gadsimtu
     * (0 → 18xx, 1 → 19xx, 2 → 20xx). Atgriež null, ja kods nav derīgs.
     */
    public static function birthDateFromPersonasKods(?string $code): ?Carbon
    {
        $digits = preg_replace('/\D/', '', (string) $code);

        if (strlen($digits) !== 11) {
            return null;
        }

        $day = (int) substr($digits, 0, 2);
        $month = (int) substr($digits, 2, 2);
        $yearShort = (int) substr($digits, 4, 2);
        $century = match ((int) $digits[6]) {
            0 => 1800,
            1 => 1900,
            2 => 2000,
            default => null,
        };

        if ($century === null) {
            return null;
        }

        $year = $century + $yearShort;

        return checkdate($month, $day, $year) ? Carbon::create($year, $month, $day)->startOfDay() : null;
    }

    /**
     * Šī gada dzimšanas diena (datums), vai null, ja nav zināms datums.
     * 29. februāris neizlēciena gadā pārceļas uz 1. martu (Carbon uzvedība).
     */
    public function birthdayThisYear(): ?Carbon
    {
        if (! $this->birth_date) {
            return null;
        }

        return Carbon::create(now()->year, $this->birth_date->month, $this->birth_date->day)->startOfDay();
    }

    protected static function booted(): void
    {
        static::creating(function (Client $client): void {
            if (blank($client->created_by_user_id) && auth()->check()) {
                $client->created_by_user_id = auth()->id();
            }
        });

        // Dzimšanas datumu iegūstam no personas koda (DDMMYY-XXXXX), ja tas
        // vēl nav norādīts. Jau esošu datumu nepārrakstām.
        static::saving(function (Client $client): void {
            // Juridiskajām personām personas koda laukā ir reģistrācijas
            // numurs, no kura dzimšanas datumu neatvasina.
            if ($client->isLegalPerson()) {
                return;
            }

            if (blank($client->birth_date) && filled($client->personas_kods)) {
                $client->birth_date = self::birthDateFromPersonasKods($client->personas_kods);
            }
        });

        // Kad klients kļūst "Laimīgs" (noslēgts darījums), apsveikumi tiek
        // ieslēgti automātiski. Manuāla izslēgšana paliek spēkā, tāpēc
        // ieslēdzam tikai brīdī, kad statuss mainās uz "laimigs".
        static::saving(function (Client $client): void {
            if ($client->status === 'laimigs' && $client->isDirty('status')) {
                $client->greetings_enabled = true;
            }
        });

        // "Laimīgos" klientus (noslēgts darījums) dzēst nedrīkst - ne ar
        // mīksto, ne neatgriezenisko dzēšanu, ne adminiem, ne aģentiem.
        static::deleting(fn (Client $client): bool => ! $client->isLaimigs());
        static::forceDeleting(fn (Client $client): bool => ! $client->isLaimigs());

        static::forceDeleting(function (Client $client): void {
            $client->attachments()->get()->each(function ($attachment): void {
                Storage::disk($attachment->disk)->delete($attachment->path);
                $attachment->delete();
            });
        });

        static::created(fn (Client $c) => app(AuditLogger::class)->log('create', 'client', $c->id, null, $c->toArray()));

        static::updated(function (Client $c) {
            $changes = $c->getChanges();
            $meaningful = array_diff_key($changes, ['updated_at' => true]);
            if ($meaningful === []) {
                return;
            }
            app(AuditLogger::class)->log('update', 'client', $c->id, array_intersect_key($c->getOriginal(), $changes), $changes);
        });

        static::deleted(fn (Client $c) => app(AuditLogger::class)->log('delete', 'client', $c->id, $c->toArray(), null));
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(PropertyCache::class, 'client_properties', 'client_id', 'property_id')
            ->withPivot('relation', 'notes_md')
            ->withTimestamps();
    }

    public function crmProperties(): BelongsToMany
    {
        return $this->belongsToMany(CrmProperty::class, 'client_crm_properties', 'client_id', 'crm_property_id')
            ->using(ClientCrmProperty::class)
            ->withPivot('relation', 'notes_md')
            ->withTimestamps();
    }

    public function viewings(): HasMany
    {
        return $this->hasMany(Viewing::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderBy('sort_order');
    }

    public function wpformEntries(): HasMany
    {
        return $this->hasMany(WpformEntry::class)->orderByDesc('created_at');
    }

    /** Nosūtītie apsveikumu e-pasti (dzimšanas diena, svētki). */
    public function greetingLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class, 'client_id')
            ->where('context', 'like', 'greeting%')
            ->orderByDesc('created_at');
    }

    public function buyerOffers(): HasMany
    {
        return $this->hasMany(BuyerPropertyOffer::class, 'client_id');
    }
}
