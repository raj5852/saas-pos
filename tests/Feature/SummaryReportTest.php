<?php

use App\Enums\TransitionType;
use App\Filament\Pages\SummaryReport;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\ReturnList;
use App\Models\ReturnListProduct;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('summary report aggregates between start and end month inclusive', function () {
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

    $inRange = '2026-06-15';
    $outOfRange = '2025-01-10';

    $order = Order::query()->create([
        'date' => $inRange,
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
        'date' => $outOfRange,
        'customer_id' => $customer->id,
        'invoice_no' => 2,
        'discount_amount' => 0,
        'receivable' => 500,
        'paid' => 500,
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
        'expense_date' => $inRange,
        'expense_category_id' => $category->id,
        'account_id' => $account->id,
    ]);

    $purchase = Purchase::query()->create([
        'date' => $inRange,
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'payable' => 500,
        'paid' => 200,
        'due' => 300,
        'is_opening' => false,
    ]);

    Transition::query()->create([
        'account_id' => $account->id,
        'date' => $inRange,
        'amount' => 200,
        'type' => TransitionType::Spent,
        'transitionable_type' => $purchase->getMorphClass(),
        'transitionable_id' => $purchase->id,
    ]);

    Transition::query()->create([
        'account_id' => $account->id,
        'date' => $inRange,
        'amount' => 120,
        'type' => TransitionType::Received,
        'transitionable_type' => $order->getMorphClass(),
        'transitionable_id' => $order->id,
    ]);

    $summary = SummaryReport::summaryForRange('2026-01-01', '2026-12-31');

    expect($summary['sale_amount'])->toBe(120.0)
        ->and($summary['purchase_cost'])->toBe(70.0)
        ->and($summary['expense'])->toBe(25.0)
        ->and($summary['sell_profit'])->toBe(50.0)
        ->and(SummaryReport::topSaleProducts('2026-01-01', '2026-12-31')->first()['product_name'])->toBe('Rice');

    config(['app.env' => 'local']);

    $this->get(SummaryReport::getUrl(['start_month' => '2026-01', 'end_month' => '2026-12']))
        ->assertSuccessful()
        ->assertSee('Summary Report')
        ->assertSee('Start month')
        ->assertSee('Top sale product')
        ->assertSee('Rahim Traders')
        ->assertSee('Karim Mia');
});

test('summary report defaults the end month to this month', function () {
    $this->travelTo('2026-03-15 10:00:00');

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $page = new SummaryReport;
    $page->mount();

    expect($page->startMonth)->toBe('2026-01')
        ->and($page->endMonth)->toBe('2026-03');
});

test('summary report top products subtract returned quantity and amount', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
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

    $order = Order::query()->create([
        'date' => '2026-06-15',
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 120,
        'paid' => 120,
        'product_returned' => 48,
        'due' => 0,
        'purchase_cost' => 70,
        'profit' => 2,
        'is_paid' => true,
    ]);

    $detail = OrderDetail::query()->create([
        'order_id' => $order->id,
        'product_id' => $rice->id,
        'main_sub_qty' => 10,
        'qty_in_text' => '10 Pices',
        'price' => 12,
        'net_amount' => 120,
    ]);

    $returnList = ReturnList::query()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'sale_date' => '2026-06-15',
        'discount' => 0,
        'total' => 48,
        'cash_refunded' => 48,
        'wallet_amount' => 0,
    ]);

    ReturnListProduct::query()->create([
        'return_list_id' => $returnList->id,
        'product_id' => $rice->id,
        'order_detail_id' => $detail->id,
        'main_sub_unit' => 4,
        'total_in_text' => '4 Pices',
        'amount' => 48,
    ]);

    $product = SummaryReport::topSaleProducts('2026-01-01', '2026-12-31')->first();

    expect($product['product_name'])->toBe('Rice')
        ->and($product['quantity'])->toBe(6.0)
        ->and($product['sale_amount'])->toBe(72.0);
});
