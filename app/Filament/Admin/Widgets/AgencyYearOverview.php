<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Models\CrmProperty;
use App\Services\AgentReports\AgentReportingService;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

class AgencyYearOverview extends Widget
{
    protected string $view = 'filament.admin.widgets.agency-year-overview';

    protected static ?int $sort = -2;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    public int $year = 0;

    public static function canView(): bool
    {
        return auth()->user()?->can('manage') ?? false;
    }

    public function mount(): void
    {
        $this->year = (int) now()->year;
    }

    public function getYearOptions(): array
    {
        $min = CrmProperty::query()
            ->where('status', 'sold')
            ->whereNotNull('sold_at')
            ->min('sold_at');
        $minYear = $min ? (int) Carbon::parse($min)->format('Y') : (int) now()->year;
        $start = min($minYear, (int) now()->year);

        $years = [];
        for ($y = (int) now()->year; $y >= $start; $y--) {
            $years[$y] = (string) $y;
        }

        if (! isset($years[$this->year])) {
            $years[$this->year] = (string) $this->year;
            krsort($years);
        }

        return $years;
    }

    public function getData(): array
    {
        $year = $this->year ?: (int) now()->year;
        $service = app(AgentReportingService::class);

        return [
            'stats' => $service->companyAnnual($year),
            'funnel' => $service->companyFunnel(
                Carbon::create($year, 1, 1)->startOfDay(),
                Carbon::create($year, 12, 31)->endOfDay(),
            ),
        ];
    }
}
