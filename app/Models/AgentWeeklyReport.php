<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class AgentWeeklyReport extends Model
{
    protected $fillable = [
        'user_id', 'week_start', 'week_end', 'submitted_at',
        'presented_properties', 'presentations', 'contacted_prospects',
        'new_partnerships', 'deals', 'auto_new_partnerships', 'auto_deals',
        'comment', 'record_events',
    ];

    protected $casts = [
        'week_start' => 'date',
        'week_end' => 'date',
        'submitted_at' => 'datetime',
        'presented_properties' => 'integer',
        'presentations' => 'integer',
        'contacted_prospects' => 'integer',
        'new_partnerships' => 'integer',
        'deals' => 'integer',
        'auto_new_partnerships' => 'integer',
        'auto_deals' => 'integer',
        'record_events' => 'array',
    ];

    public function scopeBetweenWeeks(Builder $query, Carbon|string $start, Carbon|string $end): Builder
    {
        return $query
            ->whereDate('week_start', '>=', Carbon::parse($start)->toDateString())
            ->whereDate('week_start', '<=', Carbon::parse($end)->toDateString());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(AgentWeeklyReportActivity::class, 'report_id')->orderBy('id');
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    public function partnershipsEdited(): bool
    {
        return (int) $this->new_partnerships !== (int) $this->auto_new_partnerships;
    }

    public function dealsEdited(): bool
    {
        return (int) $this->deals !== (int) $this->auto_deals;
    }

    public function totalPoints(): int
    {
        return (int) $this->activities
            ->where('status', 'accepted')
            ->sum('points');
    }

    public function pointsByCategory(): array
    {
        $totals = array_fill_keys(array_keys(AgentLeadActivity::CATEGORIES), 0);

        foreach ($this->activities as $activity) {
            if ($activity->status !== 'accepted') {
                continue;
            }

            $category = $activity->category;

            if (! array_key_exists($category, $totals)) {
                $totals[$category] = 0;
            }

            $totals[$category] += (int) $activity->points;
        }

        return $totals;
    }

    public function weekLabel(): string
    {
        return $this->week_start->format('d.m').' - '.$this->week_end->format('d.m.Y');
    }

    public function metric(string $key): int
    {
        return (int) ($this->{$key} ?? 0);
    }
}
