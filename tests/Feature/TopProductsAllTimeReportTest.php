<?php

use App\Filament\Pages\TopProductsAllTimeReport;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ReturnList;
use App\Models\ReturnListProduct;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('top products all time report ranks products by total sold quantity', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    $rice = Product::query()->create([
        'product_code' => 'RICE-001',
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);

    $oil = Product::query()->create([
        'product_code' => 'OIL-99',
        'product_name' => 'Cooking Oil',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 20,
        'purchase_cost' => 15,
    ]);

    $orderOne = Order::query()->create([
        'date' => '2026-12-10',
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 500,
        'paid' => 500,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 300,
        'profit' => 200,
        'is_paid' => true,
    ]);

    OrderDetail::query()->create([
        'order_id' => $orderOne->id,
        'product_id' => $rice->id,
        'main_sub_qty' => 30,
        'qty_in_text' => '30 Pices',
        'price' => 12,
        'net_amount' => 360,
    ]);

    $orderTwo = Order::query()->create([
        'date' => '2025-01-05',
        'customer_id' => $customer->id,
        'invoice_no' => 2,
        'discount_amount' => 0,
        'receivable' => 200,
        'paid' => 200,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 100,
        'profit' => 100,
        'is_paid' => true,
    ]);

    OrderDetail::query()->create([
        'order_id' => $orderTwo->id,
        'product_id' => $oil->id,
        'main_sub_qty' => 50,
        'qty_in_text' => '50 Pices',
        'price' => 20,
        'net_amount' => 1000,
    ]);

    $listed = TopProductsAllTimeReport::topProductsAllTimeQuery()->get();

    expect($listed)->toHaveCount(2)
        ->and($listed->first()->product_name)->toBe('Cooking Oil')
        ->and($listed->first()->netSoldQuantity())->toBe(50.0)
        ->and($listed->last()->netSoldQuantity())->toBe(30.0);

    config(['app.env' => 'local']);

    $this->get(TopProductsAllTimeReport::getUrl())
        ->assertSuccessful()
        ->assertSee('Top Products (All Time)')
        ->assertSee('Sold quantity')
        ->assertSee('RICE-001')
        ->assertSee('Rice')
        ->assertSee('Cooking Oil');
});

test('top products all time report ranks by quantity after returns', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);

    $oil = Product::query()->create([
        'product_name' => 'Cooking Oil',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 20,
        'purchase_cost' => 15,
    ]);

    $order = Order::query()->create([
        'date' => '2026-12-10',
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 680,
        'paid' => 680,
        'product_returned' => 420,
        'due' => 0,
        'purchase_cost' => 400,
        'profit' => 0,
        'is_paid' => true,
    ]);

    $riceLine = OrderDetail::query()->create([
        'order_id' => $order->id,
        'product_id' => $rice->id,
        'main_sub_qty' => 40,
        'qty_in_text' => '40 Pices',
        'price' => 12,
        'net_amount' => 480,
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
        'sale_date' => '2026-12-10',
        'discount' => 0,
        'total' => 420,
        'cash_refunded' => 420,
        'wallet_amount' => 0,
    ]);

    ReturnListProduct::query()->create([
        'return_list_id' => $returnList->id,
        'product_id' => $rice->id,
        'order_detail_id' => $riceLine->id,
        'main_sub_unit' => 35,
        'total_in_text' => '35 Pices',
        'amount' => 420,
    ]);

    $listed = TopProductsAllTimeReport::topProductsAllTimeQuery()->get();

    expect($listed->first()->product_name)->toBe('Cooking Oil')
        ->and($listed->first()->netSoldQuantity())->toBe(10.0)
        ->and($listed->last()->product_name)->toBe('Rice')
        ->and($listed->last()->netSoldQuantity())->toBe(5.0);
});
