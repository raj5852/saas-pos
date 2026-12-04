<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Damage;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a product with only inventory can be deleted', function () {
    $product = productForDeleteTest($this);
    $product->inventory()->create($product->openingInventoryAttributes(5, 0));

    expect($product->deleteRefusal())->toBeNull();

    $product->delete();

    expect(Product::query()->whereKey($product->id)->exists())->toBeFalse();
});

test('a product with damage records cannot be deleted', function () {
    $product = productForDeleteTest($this);
    $product->inventory()->create($product->openingInventoryAttributes(5, 0));

    Damage::query()->create([
        'product_id' => $product->id,
        'main_unit_qty' => 1,
        'sub_unit_qty' => 0,
        'main_sub_qty' => 1,
        'main_sub_qty_in_text' => '1 Pices',
        'date' => now()->toDateString(),
        'tenant_id' => $product->tenant_id,
    ]);

    expect($product->deleteRefusal())->toBe('Cannot delete: this product has damage records.')
        ->and(Product::query()->whereKey($product->id)->exists())->toBeTrue();
});

test('a product on a sale cannot be deleted', function () {
    $product = productForDeleteTest($this);

    $customer = Customer::query()->create([
        'name' => 'Rahim',
        'wallet_balance' => 0,
        'tenant_id' => $product->tenant_id,
    ]);

    $order = Order::query()->create([
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'date' => now()->toDateString(),
        'receivable' => 100,
        'paid' => 100,
        'due' => 0,
        'purchase_cost' => 0,
        'profit' => 0,
        'is_paid' => true,
        'tenant_id' => $product->tenant_id,
    ]);

    OrderDetail::query()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'main_sub_qty' => 1,
        'qty_in_text' => '1 Pices',
        'price' => 100,
        'net_amount' => 100,
        'tenant_id' => $product->tenant_id,
    ]);

    expect($product->deleteRefusal())->toBe('Cannot delete: this product has sale records.')
        ->and(Product::query()->whereKey($product->id)->exists())->toBeTrue();
});

test('a product on a purchase cannot be deleted', function () {
    $product = productForDeleteTest($this);

    $supplier = Supplier::query()->create([
        'name' => 'Karim',
        'wallet_balance' => 0,
        'tenant_id' => $product->tenant_id,
    ]);

    $purchase = Purchase::query()->create([
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'date' => now()->toDateString(),
        'payable' => 50,
        'paid' => 50,
        'due' => 0,
        'tenant_id' => $product->tenant_id,
    ]);

    PurchaseDetail::query()->create([
        'purchase_id' => $purchase->id,
        'product_id' => $product->id,
        'quantity_in_sub_units' => 5,
        'qty_in_text' => '5 Pices',
        'purchase_rate' => 10,
        'net_purchase_rate' => 50,
        'tenant_id' => $product->tenant_id,
    ]);

    expect($product->deleteRefusal())->toBe('Cannot delete: this product has purchase records.')
        ->and(Product::query()->whereKey($product->id)->exists())->toBeTrue();
});

function productForDeleteTest(object $test): Product
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);
    $unit = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);

    return Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 8,
        'tenant_id' => $tenant->id,
    ]);
}
