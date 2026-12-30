<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentWeeklyReportActivity extends Model
{
    protected $fillable = [
        'report_id', 'activity_id', 'name', 'category', 'unit_label',
        'unit_size', 'points_per_unit', 'quantity', 'points', 'status',
        'rejected_at', 'rejected_by_user_id', 'admin_edited',
    ];

    protected $casts = [
        'unit_size' => 'integer',
        'points_per_unit' => 'integer',
        'quantity' => 'integer',
        'points' => 'integer',
        'rejected_at' => 'datetime',
        'admin_edited' => 'boolean',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(AgentWeeklyReport::class, 'report_id');
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(AgentLeadActivity::class, 'activity_id');
    }

    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by_user_id');
    }

    public function calculatedPoints(): int
    {
        if ($this->status === 'rejected') {
            return 0;
        }

        $size = max(1, (int) $this->unit_size);

        return intdiv(max(0, (int) $this->quantity), $size) * (int) $this->points_per_unit;
    }

    public function recalculatePoints(): void
    {
        $this->points = $this->calculatedPoints();
    }

    public function categoryLabel(): string
    {
        return AgentLeadActivity::CATEGORIES[$this->category] ?? $this->category;
    }
}
