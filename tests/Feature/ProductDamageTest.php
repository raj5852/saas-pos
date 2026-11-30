<?php

use App\Models\Category;
use App\Models\Damage;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\ProductDamageRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function attachPurchaseBatch(Product $product, int $quantityInSubUnits, string $date, int $billNo): PurchaseDetail
{
    $supplier = Supplier::query()->firstOrCreate(
        [
            'tenant_id' => $product->tenant_id,
            'is_default' => true,
        ],
        [
            'name' => 'Default Supplier',
        ],
    );

    $purchase = Purchase::query()->create([
        'date' => $date,
        'supplier_id' => $supplier->id,
        'bill_no' => $billNo,
        'payable' => 0,
        'paid' => 0,
        'due' => 0,
        'is_opening' => false,
        'tenant_id' => $product->tenant_id,
    ]);

    return PurchaseDetail::query()->create([
        'purchase_id' => $purchase->id,
        'product_id' => $product->id,
        'quantity_in_sub_units' => $quantityInSubUnits,
        'qty_in_text' => 'batch',
        'purchase_rate' => 40,
        'net_purchase_rate' => 0,
        'tenant_id' => $product->tenant_id,
    ]);
}

/**
 * @param  list<int>  $purchaseBatches
 * @return array{0: Product, 1: array<string, mixed>}
 */
function createProductWithDualUnitInventory(int $availableStock, array $purchaseBatches = []): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    test()->actingAs($user);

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

    $inventory = $product->openingInventoryAttributes(
        intdiv($availableStock, 12),
        $availableStock % 12,
    );

    $product->inventory()->create($inventory);

    foreach ($purchaseBatches as $index => $batchQty) {
        attachPurchaseBatch(
            $product,
            $batchQty,
            sprintf('2026-11-%02d', $index + 1),
            $index + 1,
        );
    }

    return [$product->fresh(['inventory']), ['tenant' => $tenant, 'user' => $user]];
}

test('record damage reduces available stock and increases damaged for dual unit product', function () {
    [$product] = createProductWithDualUnitInventory(38, [38]);

    $recorder = app(ProductDamageRecorder::class);

    $damage = $recorder->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 1,
        'sub_unit_qty' => 2,
        'main_sub_qty' => 14,
        'main_sub_qty_in_text' => '1 Dozon 2 Pices',
        'date' => now()->toDateString(),
        'note' => 'Broken',
    ]);

    $product->inventory?->refresh();

    expect($damage)->toBeInstanceOf(Damage::class)
        ->and($damage->purchase_detail_allocations)->toHaveCount(1)
        ->and($product->inventory?->available_stock)->toBe(24)
        ->and($product->inventory?->available_stock_in_text)->toBe('2 Dozon')
        ->and($product->inventory?->damaged)->toBe(14)
        ->and($product->inventory?->damaged_in_text)->toBe('1 Dozon 2 Pices')
        ->and((float) $product->inventory?->purchase_value)->toBe(80.0);

    $detail = PurchaseDetail::query()->first();

    expect($detail?->available_main_sub_qty)->toBe(24)
        ->and($detail?->damage_main_sub_qty)->toBe(14);
});

test('damage quantity from units for single unit product uses main qty only', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $pieces = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);
    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);

    $product = Product::query()->create([
        'product_name' => 'Single unit',
        'category_id' => $category->id,
        'unit_id' => $pieces->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 8,
        'tenant_id' => $tenant->id,
    ]);

    $product->inventory()->create(
        $product->openingInventoryAttributes(mainOpening: 20, subOpening: 0),
    );

    attachPurchaseBatch($product, 20, '2026-11-01', 1);

    $recorder = app(ProductDamageRecorder::class);

    expect($recorder->quantityFromUnits($product, 5, 99))->toBe(5)
        ->and($recorder->quantityInText($product, 5, 0))->toBe('5 Pices');

    $recorder->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 5,
        'sub_unit_qty' => null,
        'main_sub_qty' => 5,
        'main_sub_qty_in_text' => '5 Pices',
        'date' => now()->toDateString(),
        'note' => null,
    ]);

    $product->inventory?->refresh();

    expect($product->inventory?->available_stock)->toBe(15)
        ->and($product->inventory?->damaged)->toBe(5);
});

test('deleting damage restores available stock and reduces damaged totals', function () {
    [$product] = createProductWithDualUnitInventory(38, [38]);

    $recorder = app(ProductDamageRecorder::class);

    $damage = $recorder->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 1,
        'sub_unit_qty' => 2,
        'main_sub_qty' => 14,
        'main_sub_qty_in_text' => '1 Dozon 2 Pices',
        'date' => now()->toDateString(),
        'note' => 'Broken',
    ]);

    $product->inventory?->refresh();

    expect($product->inventory?->available_stock)->toBe(24)
        ->and($product->inventory?->damaged)->toBe(14);

    expect($recorder->deleteRecord($damage))->toBeTrue()
        ->and(Damage::query()->find($damage->id))->toBeNull();

    $product->inventory?->refresh();

    expect($product->inventory?->available_stock)->toBe(38)
        ->and($product->inventory?->available_stock_in_text)->toBe('3 Dozon 2 Pices')
        ->and($product->inventory?->damaged)->toBe(0)
        ->and($product->inventory?->damaged_in_text)->toBe('0 Dozon');

    $detail = PurchaseDetail::query()->first();

    expect($detail?->available_main_sub_qty)->toBe(38)
        ->and($detail?->damage_main_sub_qty)->toBe(0);
});

test('record damage throws when quantity exceeds available stock', function () {
    [$product] = createProductWithDualUnitInventory(10, [10]);

    app(ProductDamageRecorder::class)->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 1,
        'sub_unit_qty' => 1,
        'main_sub_qty' => 13,
        'main_sub_qty_in_text' => '1 Dozon 1 Pices',
        'date' => now()->toDateString(),
        'note' => null,
    ]);
})->throws(RuntimeException::class, 'Damage quantity exceeds available stock.');

test('damage allocates fifo across purchase detail lines', function () {
    $perBatch = (5 * 12) + 1;

    [$product] = createProductWithDualUnitInventory($perBatch * 3, [$perBatch, $perBatch, $perBatch]);

    $details = PurchaseDetail::query()->orderBy('id')->get();

    $damage = app(ProductDamageRecorder::class)->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 10,
        'sub_unit_qty' => 0,
        'main_sub_qty' => 120,
        'main_sub_qty_in_text' => '10 Dozon',
        'date' => now()->toDateString(),
        'note' => 'Bulk spoilage',
    ]);

    $details->each->refresh();

    expect($damage->purchase_detail_allocations)->toHaveCount(2)
        ->and($details[0]->available_main_sub_qty)->toBe(0)
        ->and($details[0]->damage_main_sub_qty)->toBe($perBatch)
        ->and($details[1]->available_main_sub_qty)->toBe($perBatch - 59)
        ->and($details[1]->damage_main_sub_qty)->toBe(59)
        ->and($details[2]->available_main_sub_qty)->toBe($perBatch)
        ->and((int) ($details[2]->damage_main_sub_qty ?? 0))->toBe(0);
});
