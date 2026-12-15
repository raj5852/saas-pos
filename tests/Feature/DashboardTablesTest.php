<?php

use App\Enums\TransitionType;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\RecentTransitionsTable;
use App\Filament\Widgets\TopSellingProductsTable;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ReturnList;
use App\Models\ReturnListProduct;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('dashboard shows recent transitions and top selling product tables', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 0,
        'current_balance' => 0,
    ]);

    Transition::query()->create([
        'account_id' => $account->id,
        'date' => '2026-12-04',
        'amount' => 100,
        'type' => TransitionType::Received,
        'note' => 'Opening receipt',
    ]);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);
    $oil = Product::query()->create([
        'product_name' => 'Oil',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 20,
        'purchase_cost' => 15,
    ]);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);

    $order = Order::query()->create([
        'date' => '2026-12-04',
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 140,
        'paid' => 140,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 80,
        'profit' => 60,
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

    OrderDetail::query()->create([
        'order_id' => $order->id,
        'product_id' => $oil->id,
        'main_sub_qty' => 1,
        'qty_in_text' => '1 Pices',
        'price' => 20,
        'net_amount' => 20,
    ]);

    expect(RecentTransitionsTable::recentTransitionsQuery()->count())->toBe(1)
        ->and(RecentTransitionsTable::recentTransitionsQuery()->first()?->type)->toBe(TransitionType::Received)
        ->and(TopSellingProductsTable::topSellingProductsQuery()->value('product_name'))->toBe('Rice');

    config(['app.env' => 'local']);

    $this->get(Dashboard::getUrl())
        ->assertSuccessful()
        ->assertSee('Recent transactions')
        ->assertSee('Top selling products')
        ->assertSee('Rice')
        ->assertSee('Cash');
});

test('dashboard top selling products rank by quantity after returns', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);
    $oil = Product::query()->create([
        'product_name' => 'Oil',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 20,
        'purchase_cost' => 15,
    ]);
    $customer = Customer::query()->create(['name' => 'Karim Mia']);

    $order = Order::query()->create([
        'date' => '2026-12-04',
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 560,
        'paid' => 560,
        'product_returned' => 300,
        'due' => 0,
        'purchase_cost' => 300,
        'profit' => 0,
        'is_paid' => true,
    ]);

    $riceLine = OrderDetail::query()->create([
        'order_id' => $order->id,
        'product_id' => $rice->id,
        'main_sub_qty' => 30,
        'qty_in_text' => '30 Pices',
        'price' => 12,
        'net_amount' => 360,
    ]);

    OrderDetail::query()->create([
        'order_id' => $order->id,
        'product_id' => $oil->id,
        'main_sub_qty' => 10,
        'qty_in_text' => '10 Pices',
        'price' => 20,
        'net_amount' => 200,
    ]);

    $returnList = ReturnList::query()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'sale_date' => '2026-12-04',
        'discount' => 0,
        'total' => 300,
        'cash_refunded' => 300,
        'wallet_amount' => 0,
    ]);

    ReturnListProduct::query()->create([
        'return_list_id' => $returnList->id,
        'product_id' => $rice->id,
        'order_detail_id' => $riceLine->id,
        'main_sub_unit' => 25,
        'total_in_text' => '25 Pices',
        'amount' => 300,
    ]);

    $listed = TopSellingProductsTable::topSellingProductsQuery()->get();

    expect($listed->first()->product_name)->toBe('Oil')
        ->and($listed->first()->netSoldQuantity())->toBe(10.0)
        ->and($listed->first()->netSaleAmount())->toBe(200.0)
        ->and($listed->last()->product_name)->toBe('Rice')
        ->and($listed->last()->netSoldQuantity())->toBe(5.0)
        ->and($listed->last()->netSaleAmount())->toBe(60.0);
});
