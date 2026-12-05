<?php

use App\Enums\TransitionType;
use App\Filament\Pages\CurrentMonthReport;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('current month report summarises sales costs expenses and lists this months activity', function () {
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
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $productCategory = Category::query()->create(['name' => 'Grocery']);
    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $productCategory->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);

    $inMonth = now()->startOfMonth()->toDateString();
    $lastMonth = now()->subMonth()->endOfMonth()->toDateString();

    $order = Order::query()->create([
        'date' => $inMonth,
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 120,
        'paid' => 120,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 70,
        'profit' => 50,
        'is_paid' => true,
    ]);

    Order::query()->create([
        'date' => $lastMonth,
        'customer_id' => $customer->id,
        'invoice_no' => 2,
        'discount_amount' => 0,
        'receivable' => 999,
        'paid' => 999,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 1,
        'profit' => 1,
        'is_paid' => true,
    ]);

    OrderDetail::query()->create([
        'order_id' => $order->id,
        'product_id' => $rice->id,
        'main_sub_qty' => 10,
        'qty_in_text' => '10 Pices',
        'price' => 12,
        'net_amount' => 120,
    ]);

    Expense::query()->create([
        'expense_name' => 'Rent',
        'expense_amount' => 25,
        'expense_date' => $inMonth,
        'expense_category_id' => $category->id,
        'account_id' => $account->id,
    ]);

    $purchase = Purchase::query()->create([
        'date' => $inMonth,
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'payable' => 500,
        'paid' => 200,
        'due' => 300,
        'is_opening' => false,
    ]);

    Transition::query()->create([
        'account_id' => $account->id,
        'date' => $inMonth,
        'amount' => 200,
        'type' => TransitionType::Spent,
        'transitionable_type' => $purchase->getMorphClass(),
        'transitionable_id' => $purchase->id,
    ]);

    Transition::query()->create([
        'account_id' => $account->id,
        'date' => $inMonth,
        'amount' => 120,
        'type' => TransitionType::Received,
        'transitionable_type' => $order->getMorphClass(),
        'transitionable_id' => $order->id,
    ]);

    $year = now()->year;
    $month = now()->month;

    $summary = CurrentMonthReport::summaryForMonth($year, $month);

    expect($summary['sale_amount'])->toBe(120.0)
        ->and($summary['purchase_cost'])->toBe(70.0)
        ->and($summary['expense'])->toBe(25.0)
        ->and($summary['sell_profit'])->toBe(50.0)
        ->and(CurrentMonthReport::topSaleProducts($year, $month)->first()['product_name'])->toBe('Rice');

    config(['app.env' => 'local']);

    $this->get(CurrentMonthReport::getUrl())
        ->assertSuccessful()
        ->assertSee('Current Month Report')
        ->assertSee('Top sale product')
        ->assertSee('Rahim Traders')
        ->assertSee('Karim Mia');
});
