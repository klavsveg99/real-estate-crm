<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentLeadActivity extends Model
{
    public const CATEGORIES = [
        'clients' => 'Klienti',
        'sales' => 'Pārdošana',
        'marketing' => 'Mārketings',
    ];

    protected $fillable = [
        'name', 'category', 'unit_label', 'unit_size', 'points_per_unit',
        'active', 'sort_order',
    ];

    protected $casts = [
        'unit_size' => 'integer',
        'points_per_unit' => 'integer',
        'active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function pointsForQuantity(int $quantity): int
    {
        $size = max(1, (int) $this->unit_size);

        return intdiv(max(0, $quantity), $size) * (int) $this->points_per_unit;
    }

    public function pointsHint(): string
    {
        $size = max(1, (int) $this->unit_size);
        $points = (int) $this->points_per_unit;

        if ($size === 1) {
            return $points.' '.($points === 1 ? 'punkts' : 'punkti').' par vienu';
        }

        return $points.' '.($points === 1 ? 'punkts' : 'punkti').' par katriem '.$size;
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }
}
