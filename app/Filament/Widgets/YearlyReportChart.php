<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Purchase;
use Filament\Widgets\ChartWidget;

class YearlyReportChart extends ChartWidget
{
    protected static ?int $sort = -9;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Yearly Report';

    protected ?string $maxHeight = '320px';

    /**
     * @var int | string | array<string, int | null>
     */
    protected int|string|array $columnSpan = 'full';

    /**
     * @return list<string>
     */
    public static function monthLabels(): array
    {
        return [
            'January',
            'February',
            'March',
            'April',
            'May',
            'June',
            'July',
            'August',
            'September',
            'October',
            'November',
            'December',
        ];
    }

    /**
     * @return array{purchased: list<float>, sold: list<float>}
     */
    public static function monthlyTotals(int $year): array
    {
        $purchased = [];
        $sold = [];

        for ($month = 1; $month <= 12; $month++) {
            $purchased[] = round((float) Purchase::query()
                ->whereYear('date', $year)
                ->whereMonth('date', $month)
                ->sum('payable'), 2);

            $sold[] = round((float) Order::query()
                ->whereYear('date', $year)
                ->whereMonth('date', $month)
                ->sum('receivable'), 2);
        }

        return [
            'purchased' => $purchased,
            'sold' => $sold,
        ];
    }

    protected function getData(): array
    {
        $totals = self::monthlyTotals((int) now()->year);

        return [
            'datasets' => [
                [
                    'label' => 'Purchased Amount',
                    'data' => $totals['purchased'],
                    'backgroundColor' => '#6b7280',
                    'borderColor' => '#6b7280',
                    'borderWidth' => 1,
                ],
                [
                    'label' => 'Sold Amount',
                    'data' => $totals['sold'],
                    'backgroundColor' => '#f59e0b',
                    'borderColor' => '#f59e0b',
                    'borderWidth' => 1,
                ],
            ],
            'labels' => self::monthLabels(),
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
