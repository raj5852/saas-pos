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

class TodayReport extends Page
{
    use HasPageShield;
    use TranslatesNavigation;

    protected static ?string $slug = 'today-report';

    protected static ?string $navigationLabel = 'Today Report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.today-report';

    public function getTitle(): string|Htmlable
    {
        return __('Today Report');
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
        return self::summaryForDate(now()->toDateString());
    }

    /**
     * @return array{
     *     sale_amount: float,
     *     purchase_cost: float,
     *     expense: float,
     *     sell_profit: float,
     * }
     */
    public static function summaryForDate(string $date): array
    {
        $orders = Order::query()
            ->whereBetween('date', [$date, $date.' 23:59:59'])
            ->toBase()
            ->selectRaw('SUM(receivable - product_returned) as sale_amount')
            ->selectRaw('SUM(purchase_cost) as purchase_cost')
            ->selectRaw('SUM(profit) as sell_profit')
            ->first();

        return [
            'sale_amount' => round((float) ($orders->sale_amount ?? 0), 2),
            'purchase_cost' => round((float) ($orders->purchase_cost ?? 0), 2),
            'expense' => round((float) Expense::query()
                ->whereBetween('expense_date', [$date, $date.' 23:59:59'])
                ->sum('expense_amount'), 2),
            'sell_profit' => round((float) ($orders->sell_profit ?? 0), 2),
        ];
    }

    public static function topSaleProductsQuery(string $date): Builder
    {
        $ordersOnDate = function (Builder $orderQuery) use ($date): void {
            $orderQuery->whereBetween('date', [$date, $date.' 23:59:59']);
        };

        $query = Product::query()
            ->whereHas('orderDetails', function (Builder $detailQuery) use ($ordersOnDate): void {
                $detailQuery->whereHas('order', $ordersOnDate);
            });

        Product::withSoldAndReturnSums($query, $ordersOnDate);

        return Product::orderByNetSaleAmount($query);
    }

    /**
     * @return Collection<int, array{product_name: string, quantity: float, sale_amount: float}>
     */
    public static function topSaleProducts(string $date): Collection
    {
        return self::topSaleProductsQuery($date)
            ->get()
            ->map(fn (Product $product): array => [
                'product_name' => $product->product_name,
                'quantity' => $product->netSoldQuantity(),
                'sale_amount' => $product->netSaleAmount(),
            ]);
    }
}
