<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Product;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

class CurrentMonthReport extends Page
{
    use HasPageShield;
    use TranslatesNavigation;

    protected static ?string $slug = 'current-month-report';

    protected static ?string $navigationLabel = 'Current Month Report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.current-month-report';

    public function getTitle(): string|Htmlable
    {
        return __('Current Month Report').' ('.now()->translatedFormat('F Y').')';
    }

    /**
     * @return array{
     *     sale_amount: float,
     *     purchase_cost: float,
     *     expense: float,
     *     sell_profit: float,
     * }
     */
    public function summary(): array
    {
        return self::summaryForMonth(now()->year, now()->month);
    }

    /**
     * @return array{
     *     sale_amount: float,
     *     purchase_cost: float,
     *     expense: float,
     *     sell_profit: float,
     * }
     */
    public static function summaryForMonth(int $year, int $month): array
    {
        $orders = Order::query();
        self::whereMonth($orders, 'date', $year, $month);

        $expenses = Expense::query();
        self::whereMonth($expenses, 'expense_date', $year, $month);

        return [
            'sale_amount' => round((float) $orders->clone()->sum('receivable'), 2),
            'purchase_cost' => round((float) $orders->clone()->sum('purchase_cost'), 2),
            'expense' => round((float) $expenses->sum('expense_amount'), 2),
            'sell_profit' => round((float) $orders->clone()->sum('profit'), 2),
        ];
    }

    public static function topSaleProductsQuery(int $year, int $month): Builder
    {
        $orderDetailsInMonth = function (Builder $query) use ($year, $month): void {
            $query->whereHas('order', function (Builder $orderQuery) use ($year, $month): void {
                self::whereMonth($orderQuery, 'date', $year, $month);
            });
        };

        return Product::query()
            ->whereHas('orderDetails', $orderDetailsInMonth)
            ->withSum(['orderDetails as quantity' => $orderDetailsInMonth], 'main_sub_qty')
            ->withSum(['orderDetails as sale_amount' => $orderDetailsInMonth], 'net_amount')
            ->orderByDesc('sale_amount');
    }

    public static function topSaleProductsQueryForCurrentMonth(): Builder
    {
        return self::topSaleProductsQuery(now()->year, now()->month);
    }

    /**
     * @return Collection<int, array{product_name: string, quantity: float, sale_amount: float}>
     */
    public static function topSaleProducts(int $year, int $month): Collection
    {
        return self::topSaleProductsQuery($year, $month)
            ->get()
            ->map(fn (Product $product): array => [
                'product_name' => $product->product_name,
                'quantity' => round((float) $product->quantity, 2),
                'sale_amount' => round((float) $product->sale_amount, 2),
            ]);
    }

    public static function whereMonth(Builder $query, string $column, ?int $year = null, ?int $month = null): Builder
    {
        $year ??= now()->year;
        $month ??= now()->month;

        return $query
            ->whereYear($column, $year)
            ->whereMonth($column, $month);
    }
}
