<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Services\AgentReports\AgentReportingService;
use Filament\Widgets\Widget;

class AgentAveragesOverview extends Widget
{
    protected string $view = 'filament.admin.widgets.agent-averages-overview';

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->can('manage') ?? false;
    }

    public function getRows(): array
    {
        $service = app(AgentReportingService::class);
        $rows = [];

        foreach ($service->activeAgents() as $agent) {
            $rows[] = [
                'agent' => $agent,
                'avg' => $service->averageActivity($agent),
            ];
        }

        return $rows;
    }
}
