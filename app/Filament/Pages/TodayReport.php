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
        $orders = Order::query()->whereDate('date', $date);

        return [
            'sale_amount' => round((float) $orders->clone()->sum('receivable'), 2),
            'purchase_cost' => round((float) $orders->clone()->sum('purchase_cost'), 2),
            'expense' => round((float) Expense::query()->whereDate('expense_date', $date)->sum('expense_amount'), 2),
            'sell_profit' => round((float) $orders->clone()->sum('profit'), 2),
        ];
    }

    public static function topSaleProductsQuery(string $date): Builder
    {
        $orderDetailsOnDate = function (Builder $query) use ($date): void {
            $query->whereHas('order', fn (Builder $orderQuery): Builder => $orderQuery->whereDate('date', $date));
        };

        return Product::query()
            ->whereHas('orderDetails', $orderDetailsOnDate)
            ->withSum(['orderDetails as quantity' => $orderDetailsOnDate], 'main_sub_qty')
            ->withSum(['orderDetails as sale_amount' => $orderDetailsOnDate], 'net_amount')
            ->orderByDesc('sale_amount');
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
                'quantity' => round((float) $product->quantity, 2),
                'sale_amount' => round((float) $product->sale_amount, 2),
            ]);
    }
}
