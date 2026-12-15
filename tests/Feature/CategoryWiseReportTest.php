<?php

use App\Filament\Pages\CategoryWiseReport;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\ReturnList;
use App\Models\ReturnListProduct;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('category wise report aggregates sales and purchases per category', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $supplier = Supplier::query()->create(['name' => 'Rahim Traders']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    $grocery = Category::query()->create(['name' => 'Grocery']);
    $snacks = Category::query()->create(['name' => 'Snacks']);

    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $grocery->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);

    $chips = Product::query()->create([
        'product_name' => 'Chips',
        'category_id' => $snacks->id,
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
        'receivable' => 120,
        'paid' => 120,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 70,
        'profit' => 50,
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

    $purchase = Purchase::query()->create([
        'date' => '2026-12-05',
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'payable' => 300,
        'paid' => 300,
        'due' => 0,
        'is_opening' => false,
    ]);

    PurchaseDetail::query()->create([
        'purchase_id' => $purchase->id,
        'product_id' => $chips->id,
        'quantity_in_sub_units' => 20,
        'qty_in_text' => '20 Pices',
        'purchase_rate' => 15,
        'net_purchase_rate' => 300,
    ]);

    $groceryRow = CategoryWiseReport::categoryWiseQuery()
        ->whereKey($grocery->id)
        ->first();

    $snacksRow = CategoryWiseReport::categoryWiseQuery()
        ->whereKey($snacks->id)
        ->first();

    expect((float) $groceryRow->total_sales_quantity)->toBe(10.0)
        ->and((float) $groceryRow->total_sales_amount)->toBe(120.0)
        ->and((float) $groceryRow->total_purchase_quantity)->toBe(0.0)
        ->and((float) $groceryRow->total_purchase_amount)->toBe(0.0)
        ->and((float) $snacksRow->total_sales_quantity)->toBe(0.0)
        ->and((float) $snacksRow->total_purchase_quantity)->toBe(20.0)
        ->and((float) $snacksRow->total_purchase_amount)->toBe(300.0);

    $salesCosts = CategoryWiseReport::salesPurchaseCostByCategoryId();
    $groceryProfit = 120.0 - ($salesCosts[$grocery->id] ?? 0);

    expect($groceryProfit)->toBe(20.0);

    config(['app.env' => 'local']);

    $this->get(CategoryWiseReport::getUrl())
        ->assertSuccessful()
        ->assertSee('Category-wise Report')
        ->assertSee('Total sales quantity')
        ->assertSee('Total purchase amount')
        ->assertSee('Profit')
        ->assertSee('Grocery')
        ->assertSee('Snacks');
});

test('category wise report subtracts returned quantity and amount from sales', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $grocery = Category::query()->create(['name' => 'Grocery']);

    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $grocery->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);

    $order = Order::query()->create([
        'date' => '2026-12-10',
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 120,
        'paid' => 120,
        'product_returned' => 48,
        'due' => 0,
        'purchase_cost' => 60,
        'profit' => 12,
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
        'sale_date' => '2026-12-10',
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
        'purchase_detail_allocations' => [],
    ]);

    $groceryRow = CategoryWiseReport::categoryWiseQuery()
        ->whereKey($grocery->id)
        ->first();

    expect((float) $groceryRow->total_sales_quantity)->toBe(6.0)
        ->and((float) $groceryRow->total_sales_amount)->toBe(72.0);

    $salesCosts = CategoryWiseReport::salesPurchaseCostByCategoryId();
    $groceryProfit = 72.0 - ($salesCosts[$grocery->id] ?? 0);

    expect($groceryProfit)->toBe(12.0);
});
