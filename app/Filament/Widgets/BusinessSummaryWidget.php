<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Purchase;
use Filament\Widgets\Widget;

class BusinessSummaryWidget extends Widget
{
    protected static ?int $sort = -10;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.business-summary-widget';

    /**
     * @var int | string | array<string, int | null>
     */
    protected int|string|array $columnSpan = 'full';

    /**
     * @return array{
     *     net_sale: float,
     *     sale_due: float,
     *     sale_return: float,
     *     expense: float,
     *     net_purchase: float,
     *     purchase_due: float,
     *     profit: float,
     *     total_customers: int,
     * }
     */
    public function businessSummary(): array
    {
        return self::metrics();
    }

    /**
     * @return array{
     *     net_sale: float,
     *     sale_due: float,
     *     sale_return: float,
     *     expense: float,
     *     net_purchase: float,
     *     purchase_due: float,
     *     profit: float,
     *     total_customers: int,
     * }
     */
    public static function metrics(): array
    {
        $receivable = (float) Order::query()->sum('receivable');
        $saleReturn = (float) Order::query()->sum('product_returned');
        $saleProfit = (float) Order::query()->sum('profit');
        $expense = (float) Expense::query()->sum('expense_amount');

        return [
            'net_sale' => round($receivable - $saleReturn, 2),
            'sale_due' => round((float) Order::query()->sum('due'), 2),
            'sale_return' => round($saleReturn, 2),
            'expense' => round($expense, 2),
            'net_purchase' => round((float) Purchase::query()->sum('payable'), 2),
            'purchase_due' => round((float) Purchase::query()->sum('due'), 2),
            'profit' => round($saleProfit - $expense, 2),
            'total_customers' => Customer::query()->excludingDefault()->count(),
        ];
    }
}
