<?php

use App\Filament\Pages\Sales;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('sales lists the shop orders and hides other shops', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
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

    $dueOrder = Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customer->id,
        'invoice_no' => 12,
        'discount' => 20,
        'is_flat_discount' => true,
        'discount_amount' => 20,
        'receivable' => 180,
        'paid' => 150,
        'product_returned' => 5,
        'due' => 30,
        'purchase_cost' => 100,
        'profit' => 80,
        'is_paid' => false,
    ]);

    foreach ([$rice, $oil] as $product) {
        OrderDetail::query()->create([
            'order_id' => $dueOrder->id,
            'product_id' => $product->id,
            'main_sub_qty' => 1,
            'qty_in_text' => '1 Pices',
            'price' => 20,
            'net_amount' => 20,
        ]);
    }

    $paidOrder = Order::query()->create([
        'date' => '2026-11-28',
        'customer_id' => $customer->id,
        'invoice_no' => 8,
        'discount_amount' => 0,
        'receivable' => 40,
        'paid' => 40,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 25,
        'profit' => 15,
        'is_paid' => true,
    ]);

    OrderDetail::query()->create([
        'order_id' => $paidOrder->id,
        'product_id' => $rice->id,
        'main_sub_qty' => 1,
        'qty_in_text' => '1 Pices',
        'price' => 40,
        'net_amount' => 40,
    ]);

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);

    $hiddenCustomer = Customer::query()->create(['name' => 'Hidden Customer']);

    Order::query()->create([
        'date' => '2026-11-27',
        'customer_id' => $hiddenCustomer->id,
        'invoice_no' => 99,
        'receivable' => 80,
        'paid' => 80,
        'due' => 0,
        'purchase_cost' => 50,
        'profit' => 30,
        'is_paid' => true,
    ]);

    $this->actingAs($user);

    config(['app.env' => 'local']);

    $this->get(Sales::getUrl())
        ->assertOk()
        ->assertSee('Sales')
        ->assertSee('Invoice No.')
        ->assertSee('Customer')
        ->assertSee('Items')
        ->assertSee('Date')
        ->assertSee('Discount')
        ->assertSee('Receivable')
        ->assertSee('Paid')
        ->assertSee('Product Returned')
        ->assertSee('Due')
        ->assertSee('Purchase Cost')
        ->assertSee('Profit')
        ->assertSee('Status')
        ->assertSee('Karim Mia')
        ->assertSee('filters%5Bcustomer%5D%5Bvalue%5D='.$customer->uuid, false)
        ->assertSee('Nov 29, 2026')
        ->assertSeeInOrder(['Rice * 1 Pices', 'Oil * 1 Pices'], false)
        ->assertSee('12')
        ->assertSee('20.00')
        ->assertSee('180.00')
        ->assertSee('150.00')
        ->assertSee('5.00')
        ->assertSee('30.00')
        ->assertSee('100.00')
        ->assertSee('80.00')
        ->assertSee('8')
        ->assertSee('40.00')
        ->assertSee('25.00')
        ->assertSee('15.00')
        ->assertDontSee('Hidden Customer')
        ->assertDontSee('>99<', false);
});

test('a guest is sent to the panel login from sales', function () {
    $this->get(Sales::getUrl())
        ->assertRedirect(route('filament.user.auth.login'));
});
