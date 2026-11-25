<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductInventory;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('records opening stock purchase under default supplier with no due', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Supplier::query()->create([
        'name' => 'Default Supplier',
        'is_default' => true,
        'tenant_id' => $tenant->id,
    ]);

    $pieces = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);
    $dozen = Unit::query()->create([
        'unit_name' => 'Dozon',
        'related_to_unit' => $pieces->id,
        'operator' => '*',
        'related_by_value' => 12,
        'tenant_id' => $tenant->id,
    ]);
    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);

    $product = Product::query()->create([
        'product_name' => 'Test product',
        'category_id' => $category->id,
        'unit_id' => $dozen->id,
        'sub_unit' => $pieces->id,
        'main_unit_name' => 'Dozon',
        'sub_unit_name' => 'Pices',
        'unit_operator' => '*',
        'related_by_value' => 12,
        'sale_price' => 50,
        'sub_unit_sale_price' => 4.17,
        'purchase_cost' => 40,
        'tenant_id' => $tenant->id,
    ]);

    $product->inventory()->create(
        $product->openingInventoryAttributes(mainOpening: 0, subOpening: 24)
    );

    $purchase = $product->recordOpeningStockPurchase(mainOpening: 0, subOpening: 24);

    expect($purchase)->toBeInstanceOf(Purchase::class)
        ->and($purchase->is_opening)->toBeTrue()
        ->and((float) $purchase->payable)->toBe(80.0)
        ->and((float) $purchase->paid)->toBe(80.0)
        ->and((float) $purchase->due)->toBe(0.0);

    $detail = PurchaseDetail::query()->where('purchase_id', $purchase->id)->first();

    expect($detail)->not->toBeNull()
        ->and($detail->product_id)->toBe($product->id)
        ->and($detail->quantity_in_sub_units)->toBe(24)
        ->and($detail->qty_in_text)->toBe('2 Dozon')
        ->and((float) $detail->purchase_rate)->toBe(40.0)
        ->and((float) $detail->net_purchase_rate)->toBe(80.0);

    /** @var ProductInventory $inventory */
    $inventory = $product->inventory;

    expect($inventory->purchased)->toBe(24)
        ->and($inventory->available_stock)->toBe(24);
});

test('skips opening purchase when opening stock is zero', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Supplier::query()->create([
        'name' => 'Default Supplier',
        'is_default' => true,
        'tenant_id' => $tenant->id,
    ]);

    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);
    $unit = Unit::query()->create(['unit_name' => 'kg', 'tenant_id' => $tenant->id]);

    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'kg',
        'sale_price' => 100,
        'purchase_cost' => 80,
        'tenant_id' => $tenant->id,
    ]);

    expect($product->recordOpeningStockPurchase(0, 0))->toBeNull()
        ->and(Purchase::query()->count())->toBe(0);
});
