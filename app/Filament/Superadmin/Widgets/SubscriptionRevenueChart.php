<?php

namespace App\Filament\Superadmin\Widgets;

use App\Models\SubscriptionHistory;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class SubscriptionRevenueChart extends ChartWidget
{
    protected static ?int $sort = -1;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Revenue this year';

    protected ?string $maxHeight = '320px';

    /**
     * @var int | string | array<string, int | null>
     */
    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        return [
            'datasets' => [
                [
                    'label' => 'Revenue',
                    'data' => SubscriptionHistory::monthlyRevenue((int) now()->year),
                    'backgroundColor' => '#f59e0b',
                    'borderColor' => '#f59e0b',
                    'borderWidth' => 1,
                ],
            ],
            'labels' => collect(range(1, 12))
                ->map(fn (int $month): string => Carbon::create(month: $month, day: 1)->format('F'))
                ->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'top',
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                ],
            ],
        ];
    }
}
