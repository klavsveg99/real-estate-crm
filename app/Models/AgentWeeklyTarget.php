<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentWeeklyTarget extends Model
{
    protected $fillable = [
        'user_id', 'metric', 'target_value',
    ];

    protected $casts = [
        'target_value' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
