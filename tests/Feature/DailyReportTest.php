<?php

use App\Filament\Pages\DailyReport;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\ReturnList;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('daily report lists per-day totals for the selected date range', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-15 12:00:00'));

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $supplier = Supplier::query()->create(['name' => 'Rahim Traders']);
    $category = ExpenseCategory::query()->create(['name' => 'Utilities']);
    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 0,
        'current_balance' => 0,
    ]);
    $saleDay = '2026-12-15';
    $saleDayLabel = '15 Dec 2026';

    $order = Order::query()->create([
        'date' => $saleDay,
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 1000,
        'paid' => 1000,
        'product_returned' => 80,
        'due' => 0,
        'purchase_cost' => 600,
        'profit' => 320,
        'is_paid' => true,
    ]);

    Purchase::query()->create([
        'date' => $saleDay,
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'payable' => 300,
        'paid' => 300,
        'due' => 0,
        'is_opening' => false,
    ]);

    Expense::query()->create([
        'expense_name' => 'Rent',
        'expense_amount' => 50,
        'expense_date' => $saleDay,
        'expense_category_id' => $category->id,
        'account_id' => $account->id,
    ]);

    $returnList = ReturnList::query()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'sale_date' => $saleDay,
        'discount' => 0,
        'total' => 80,
        'cash_refunded' => 80,
        'wallet_amount' => 0,
    ]);

    $returnList->created_at = Carbon::parse('2026-12-20 14:00:00');
    $returnList->updated_at = Carbon::parse('2026-12-20 14:00:00');
    $returnList->saveQuietly();

    $rows = DailyReport::dailyRows(
        Carbon::parse('2026-12-01'),
        Carbon::parse('2026-12-15'),
    );

    $saleRow = collect($rows)->firstWhere('date', $saleDayLabel);
    $laterRow = collect($rows)->firstWhere('date', '20 Dec 2026');

    expect($saleRow)->not->toBeNull()
        ->and($laterRow)->toBeNull()
        ->and($saleRow['sell_amount'])->toBe(920.0)
        ->and($saleRow['purchase_amount'])->toBe(300.0)
        ->and($saleRow['expenses'])->toBe(50.0)
        ->and($saleRow['returned'])->toBe(80.0)
        ->and($saleRow['gross_profit'])->toBe(320.0)
        ->and($saleRow['net_profit'])->toBe(270.0);

    config(['app.env' => 'local']);

    $this->get(DailyReport::getUrl())
        ->assertSuccessful()
        ->assertSee('Daily Report')
        ->assertSee('Sell amount')
        ->assertSee($saleDayLabel);
});
