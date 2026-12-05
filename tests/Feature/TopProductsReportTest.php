<?php

use App\Filament\Pages\TopProductsReport;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('top products report ranks products by sold quantity in the selected date range', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-15 12:00:00'));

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

    $decemberOrder = Order::query()->create([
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
        'order_id' => $decemberOrder->id,
        'product_id' => $rice->id,
        'main_sub_qty' => 30,
        'qty_in_text' => '30 Pices',
        'price' => 12,
        'net_amount' => 360,
    ]);

    OrderDetail::query()->create([
        'order_id' => $decemberOrder->id,
        'product_id' => $oil->id,
        'main_sub_qty' => 10,
        'qty_in_text' => '10 Pices',
        'price' => 20,
        'net_amount' => 200,
    ]);

    $novemberOrder = Order::query()->create([
        'date' => '2026-11-20',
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
        'order_id' => $novemberOrder->id,
        'product_id' => $oil->id,
        'main_sub_qty' => 100,
        'qty_in_text' => '100 Pices',
        'price' => 20,
        'net_amount' => 2000,
    ]);

    $start = Carbon::parse('2026-12-01');
    $end = Carbon::parse('2026-12-31');

    $listed = TopProductsReport::topProductsQuery($start, $end)->get();

    expect($listed)->toHaveCount(2)
        ->and($listed->first()->product_name)->toBe('Rice')
        ->and((float) $listed->first()->sold_quantity)->toBe(30.0)
        ->and((float) $listed->last()->sold_quantity)->toBe(10.0);

    config(['app.env' => 'local']);

    $this->get(TopProductsReport::getUrl())
        ->assertSuccessful()
        ->assertSee('Top Products')
        ->assertSee('Sold quantity')
        ->assertSee('RICE-001')
        ->assertSee('Rice')
        ->assertSee('Cooking Oil');
});

test('top products report defaults to the current calendar month', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-15 12:00:00'));

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $period = (new TopProductsReport)->resolvedPeriod();

    expect($period)->not->toBeNull()
        ->and($period[0]->toDateString())->toBe('2026-12-01')
        ->and($period[1]->toDateString())->toBe('2026-12-31');
});
