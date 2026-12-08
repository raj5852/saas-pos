<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Purchase;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class YearlyReportChart extends ChartWidget
{
    use HasWidgetShield;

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
        $purchasedByMonth = self::sumByMonth(Purchase::query(), 'payable', $year);
        $soldByMonth = self::sumByMonth(Order::query(), 'receivable', $year);

        $purchased = [];
        $sold = [];

        for ($month = 1; $month <= 12; $month++) {
            $purchased[] = $purchasedByMonth[$month] ?? 0.0;
            $sold[] = $soldByMonth[$month] ?? 0.0;
        }

        return [
            'purchased' => $purchased,
            'sold' => $sold,
        ];
    }

    /**
     * @param  Builder<Model>  $query
     * @return array<int, float>
     */
    private static function sumByMonth(Builder $query, string $column, int $year): array
    {
        $driver = $query->getConnection()->getDriverName();

        $monthExpression = match ($driver) {
            'sqlite' => "CAST(strftime('%m', date) AS INTEGER)",
            'pgsql' => 'EXTRACT(MONTH FROM date)::integer',
            default => 'MONTH(date)',
        };

        return $query
            ->whereYear('date', $year)
            ->selectRaw("{$monthExpression} as month, SUM({$column}) as total")
            ->groupBy('month')
            ->pluck('total', 'month')
            ->map(fn (mixed $total): float => round((float) $total, 2))
            ->all();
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
