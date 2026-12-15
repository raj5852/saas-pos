<?php

use App\Http\Controllers\GuestLocaleController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PurchaseInvoiceController;
use App\Http\Controllers\SaleChalanController;
use App\Http\Controllers\SaleInvoiceController;
use App\Http\Controllers\ShopAppearanceController;
use App\Http\Controllers\SubscriptionExpiredController;
use App\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::view('about', 'about', ['title' => 'About'])->name('about');

Route::view('privacy', 'privacy', ['title' => 'Privacy Policy'])->name('privacy');

Route::get('locale/{locale}', GuestLocaleController::class)
    ->whereIn('locale', ['en', 'bn'])
    ->name('guest.locale');

Route::get('a4-invoice/{purchase:uuid}', PurchaseInvoiceController::class)
    ->middleware('auth')
    ->name('a4-invoice.show');

Route::get('sale-invoice/{order:uuid}', SaleInvoiceController::class)
    ->middleware('auth')
    ->name('sale-invoice.show');

Route::get('sale-chalan/{order:uuid}', SaleChalanController::class)
    ->middleware('auth')
    ->name('sale-chalan.show');

Route::middleware('auth')->group(function (): void {
    Route::get('subscription-expired', SubscriptionExpiredController::class)
        ->name('subscription.expired');

    Route::post('subscription-expired/leave', [SubscriptionExpiredController::class, 'leave'])
        ->name('subscription.expired.leave');

    Route::post('shop-appearance', ShopAppearanceController::class)
        ->name('shop.appearance');
});

Route::get('test', function () {

    $start = today();

    $rangeStart = $start->copy()->startOfYear();
    $rangeEnd = $start->copy()->endOfYear();

    $salesByMonth = Order::query()
        ->whereBetween('date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
        ->get(['date', 'receivable', 'product_returned', 'purchase_cost', 'profit'])
        ->groupBy(fn (Order $order): string => $order->date->format('Y-m'))
        ->map(fn (Collection $orders): array => [
            'sales' => round((float) $orders->sum(
                fn (Order $order): float => (float) $order->receivable - (float) $order->product_returned,
            ), 2),
            'cost_of_goods_sold' => round((float) $orders->sum('purchase_cost'), 2),
            'gross_profit' => round((float) $orders->sum('profit'), 2),
        ]);

    return $salesByMonth;

    // $expensesByMonth = Expense::query()
    //     ->whereBetween('expense_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
    //     ->get(['expense_date', 'expense_amount'])
    //     ->groupBy(fn (Expense $expense): string => $expense->expense_date->format('Y-m'))
    //     ->map(fn (Collection $expenses): float => round((float) $expenses->sum('expense_amount'), 2));

    // $rows = [];
    // $cursor = $rangeStart->copy();

    // while ($cursor->lte($rangeEnd->copy()->startOfMonth())) {
    //     $key = $cursor->format('Y-m');
    //     $sales = (float) ($salesByMonth[$key]['sales'] ?? 0);
    //     $costOfGoodsSold = (float) ($salesByMonth[$key]['cost_of_goods_sold'] ?? 0);
    //     $grossProfit = (float) ($salesByMonth[$key]['gross_profit'] ?? round($sales - $costOfGoodsSold, 2));
    //     $expenseTotal = (float) ($expensesByMonth[$key] ?? 0);
    //     $netProfit = round($grossProfit - $expenseTotal, 2);

    //     $rows[] = [
    //         'month' => $cursor->format('F Y'),
    //         'sales' => $sales,
    //         'cost_of_goods_sold' => $costOfGoodsSold,
    //         'gross_profit' => $grossProfit,
    //         'expenses' => $expenseTotal,
    //         'net_profit' => $netProfit,
    //     ];

    //     $cursor->addMonth();
    // }

    // return $rows;

});
