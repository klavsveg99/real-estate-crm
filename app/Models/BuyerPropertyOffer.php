<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerPropertyOffer extends Model
{
    protected $fillable = [
        'client_id', 'crm_property_id', 'user_id',
        'sent_at', 'sent_count', 'response_status', 'responded_at',
    ];

    public const RESPONSES = [
        'interested' => 'Interesē',
        'not_interested' => 'Neinteresē',
        'viewing_requested' => 'Grib apskatīt',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'responded_at' => 'datetime',
        'sent_count' => 'integer',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(CrmProperty::class, 'crm_property_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getResponseLabelAttribute(): ?string
    {
        return self::RESPONSES[$this->response_status] ?? null;
    }
}
