<?php

use App\Filament\Pages\Returns;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ReturnList;
use App\Models\ReturnListProduct;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('returns lists this shop and hides another shop', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $unit = Unit::query()->create(['unit_name' => 'Dozon']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Dozon',
        'sale_price' => 100,
        'purchase_cost' => 80,
    ]);
    $order = Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customer->id,
        'invoice_no' => 12,
        'discount_amount' => 20,
        'receivable' => 80,
        'paid' => 50,
        'due' => 30,
        'purchase_cost' => 40,
        'profit' => 40,
        'is_paid' => false,
    ]);
    $detail = OrderDetail::query()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'main_sub_qty' => 12,
        'qty_in_text' => '1 Dozon',
        'price' => 100,
        'net_amount' => 100,
    ]);
    $returnList = ReturnList::query()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'sale_date' => '2026-11-29',
        'discount' => 0,
        'total' => 80,
        'cash_refunded' => 0,
        'wallet_amount' => 50,
    ]);
    ReturnListProduct::query()->create([
        'return_list_id' => $returnList->id,
        'product_id' => $product->id,
        'order_detail_id' => $detail->id,
        'main_sub_unit' => 12,
        'total_in_text' => '1 Dozon',
        'amount' => 80,
    ]);
    $laterOrder = Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customer->id,
        'invoice_no' => 13,
        'discount_amount' => 0,
        'receivable' => 15,
        'paid' => 15,
        'due' => 0,
        'purchase_cost' => 10,
        'profit' => 5,
        'is_paid' => true,
    ]);
    $laterDetail = OrderDetail::query()->create([
        'order_id' => $laterOrder->id,
        'product_id' => $product->id,
        'main_sub_qty' => 1,
        'qty_in_text' => '1 Pices',
        'price' => 15,
        'net_amount' => 15,
    ]);
    $laterReturn = ReturnList::query()->create([
        'order_id' => $laterOrder->id,
        'customer_id' => $customer->id,
        'sale_date' => '2026-11-29',
        'discount' => 0,
        'total' => 15,
    ]);
    ReturnListProduct::query()->create([
        'return_list_id' => $laterReturn->id,
        'product_id' => $product->id,
        'order_detail_id' => $laterDetail->id,
        'main_sub_unit' => 1,
        'total_in_text' => '1 Pices',
        'amount' => 15,
    ]);
    $olderOrder = Order::query()->create([
        'date' => '2026-11-20',
        'customer_id' => $customer->id,
        'invoice_no' => 11,
        'discount_amount' => 0,
        'receivable' => 10,
        'paid' => 10,
        'due' => 0,
        'purchase_cost' => 6,
        'profit' => 4,
        'is_paid' => true,
    ]);
    ReturnList::query()->create([
        'order_id' => $olderOrder->id,
        'customer_id' => $customer->id,
        'sale_date' => '2026-11-20',
        'discount' => 0,
        'total' => 10,
    ]);

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);

    $hiddenCustomer = Customer::query()->create(['name' => 'Hidden Customer']);
    $hiddenOrder = Order::query()->create([
        'date' => '2026-11-27',
        'customer_id' => $hiddenCustomer->id,
        'invoice_no' => 99,
        'discount_amount' => 5,
        'receivable' => 40,
        'paid' => 40,
        'due' => 0,
        'purchase_cost' => 20,
        'profit' => 20,
        'is_paid' => true,
    ]);
    ReturnList::query()->create([
        'order_id' => $hiddenOrder->id,
        'customer_id' => $hiddenCustomer->id,
        'sale_date' => '2026-11-27',
        'discount' => 0,
        'total' => 40,
    ]);

    $this->actingAs($user);

    config(['app.env' => 'local']);

    $this->get(Returns::getUrl())
        ->assertOk()
        ->assertSee('Returns')
        ->assertSee('Bill No.')
        ->assertSee('Customer')
        ->assertSee('Items')
        ->assertSee('Sell Date')
        ->assertSee('Discount')
        ->assertSee('Total')
        ->assertSee('Karim Mia')
        ->assertSee('Start date')
        ->assertSee('End date')
        ->assertSee('Invoice no')
        ->assertSee('filters%5Bcustomer%5D%5Bvalue%5D='.$customer->uuid, false)
        ->assertSee('Rice * 1 Dozon')
        ->assertSee('Nov 29, 2026')
        ->assertSee('20.00')
        ->assertSee('80.00')
        ->assertSee('12')
        ->assertDontSee('Hidden Customer')
        ->assertDontSee('>99<', false);

    $html = $this->get(Returns::getUrl())->getContent();
    $newerBill = strpos($html, '>13<');
    $firstBill = strpos($html, '>12<');
    $olderDate = strpos($html, 'Nov 20, 2026');

    expect($newerBill)->toBeInt()
        ->and($firstBill)->toBeInt()
        ->and($olderDate)->toBeInt()
        ->and($newerBill)->toBeLessThan($firstBill)
        ->and($firstBill)->toBeLessThan($olderDate);
});

test('return filters keep the matching sale date, invoice, and customer', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $karim = Customer::query()->create(['name' => 'Karim Mia']);
    $rahim = Customer::query()->create(['name' => 'Rahim Store']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 10,
        'purchase_cost' => 8,
    ]);

    $older = Order::query()->create([
        'date' => '2026-11-20',
        'customer_id' => $karim->id,
        'invoice_no' => 11,
        'receivable' => 10,
        'paid' => 10,
        'due' => 0,
        'purchase_cost' => 8,
        'profit' => 2,
        'is_paid' => true,
    ]);
    ReturnList::query()->create([
        'order_id' => $older->id,
        'customer_id' => $karim->id,
        'sale_date' => '2026-11-20',
        'total' => 10,
    ]);

    $karimSale = Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $karim->id,
        'invoice_no' => 12,
        'receivable' => 80,
        'paid' => 80,
        'due' => 0,
        'purchase_cost' => 40,
        'profit' => 40,
        'is_paid' => true,
    ]);
    ReturnList::query()->create([
        'order_id' => $karimSale->id,
        'customer_id' => $karim->id,
        'sale_date' => '2026-11-29',
        'total' => 80,
    ]);

    $rahimSale = Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $rahim->id,
        'invoice_no' => 13,
        'receivable' => 15,
        'paid' => 15,
        'due' => 0,
        'purchase_cost' => 10,
        'profit' => 5,
        'is_paid' => true,
    ]);
    ReturnList::query()->create([
        'order_id' => $rahimSale->id,
        'customer_id' => $rahim->id,
        'sale_date' => '2026-11-29',
        'total' => 15,
    ]);

    config(['app.env' => 'local']);

    $this->get(Returns::getUrl().'?'.http_build_query([
        'filters' => [
            'start_date' => ['date' => '2026-11-21'],
            'end_date' => ['date' => '2026-11-29'],
        ],
    ]))
        ->assertOk()
        ->assertDontSee('Nov 20, 2026')
        ->assertSee('Karim Mia')
        ->assertSee('Rahim Store');

    $this->get(Returns::getUrl().'?'.http_build_query([
        'filters' => [
            'invoice_no' => ['invoice_no' => '12'],
        ],
    ]))
        ->assertOk()
        ->assertSee('Karim Mia')
        ->assertDontSee('Rahim Store')
        ->assertDontSee('Nov 20, 2026');

    $this->get(Returns::getUrl().'?'.http_build_query([
        'filters' => [
            'customer' => ['value' => $rahim->uuid],
        ],
    ]))
        ->assertOk()
        ->assertSee('Rahim Store')
        ->assertDontSee('Karim Mia');
});

test('returns list hides the imei column and filter when imei is off', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    config(['app.env' => 'local']);

    $this->get(Returns::getUrl())
        ->assertOk()
        ->assertDontSee('fi-ta-header-cell-imeis')
        ->assertDontSee('tableFiltersForm.imei');
});

test('returns list shows and searches returned imeis', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);
    Setting::current()->update(['has_imei' => true]);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Phones']);
    $phone = Product::query()->create([
        'product_name' => 'Samsung A05',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 15000,
        'purchase_cost' => 10000,
        'has_imei' => true,
    ]);
    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 100,
        'purchase_cost' => 80,
    ]);
    $phoneOrder = Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customer->id,
        'invoice_no' => 41,
        'receivable' => 15000,
        'paid' => 15000,
        'due' => 0,
        'purchase_cost' => 10000,
        'profit' => 5000,
        'is_paid' => true,
    ]);
    $phoneDetail = OrderDetail::query()->create([
        'order_id' => $phoneOrder->id,
        'product_id' => $phone->id,
        'main_sub_qty' => 1,
        'qty_in_text' => '1 Pices',
        'price' => 15000,
        'net_amount' => 15000,
    ]);
    $riceOrder = Order::query()->create([
        'date' => '2026-11-28',
        'customer_id' => $customer->id,
        'invoice_no' => 42,
        'receivable' => 100,
        'paid' => 100,
        'due' => 0,
        'purchase_cost' => 80,
        'profit' => 20,
        'is_paid' => true,
    ]);
    $riceDetail = OrderDetail::query()->create([
        'order_id' => $riceOrder->id,
        'product_id' => $rice->id,
        'main_sub_qty' => 1,
        'qty_in_text' => '1 Pices',
        'price' => 100,
        'net_amount' => 100,
    ]);
    $phoneReturn = ReturnList::query()->create([
        'order_id' => $phoneOrder->id,
        'customer_id' => $customer->id,
        'sale_date' => '2026-11-29',
        'discount' => 0,
        'total' => 15000,
    ]);
    ReturnListProduct::query()->create([
        'return_list_id' => $phoneReturn->id,
        'product_id' => $phone->id,
        'order_detail_id' => $phoneDetail->id,
        'main_sub_unit' => 1,
        'total_in_text' => '1 Pices',
        'amount' => 15000,
        'imeis' => ['111111111111111'],
    ]);
    $riceReturn = ReturnList::query()->create([
        'order_id' => $riceOrder->id,
        'customer_id' => $customer->id,
        'sale_date' => '2026-11-28',
        'discount' => 0,
        'total' => 100,
    ]);
    ReturnListProduct::query()->create([
        'return_list_id' => $riceReturn->id,
        'product_id' => $rice->id,
        'order_detail_id' => $riceDetail->id,
        'main_sub_unit' => 1,
        'total_in_text' => '1 Pices',
        'amount' => 100,
    ]);

    config(['app.env' => 'local']);

    $this->get(Returns::getUrl())
        ->assertOk()
        ->assertSee('IMEI')
        ->assertSee('fi-ta-header-cell-imeis')
        ->assertSee('tableFiltersForm.imei')
        ->assertSee('111111111111111')
        ->assertSee('Samsung A05')
        ->assertSee('Rice');

    $this->get(Returns::getUrl().'?'.http_build_query([
        'search' => '111111111111111',
    ]))
        ->assertOk()
        ->assertSee('Samsung A05')
        ->assertDontSee('Rice');

    $this->get(Returns::getUrl().'?'.http_build_query([
        'filters' => [
            'imei' => ['imei' => '111111111111111'],
        ],
    ]))
        ->assertOk()
        ->assertSee('Samsung A05')
        ->assertDontSee('Rice');
});

test('a guest is sent to the panel login from returns', function () {
    $this->get(Returns::getUrl())
        ->assertRedirect(route('filament.user.auth.login'));
});
