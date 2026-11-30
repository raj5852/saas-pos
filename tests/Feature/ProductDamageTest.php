<?php

use App\Models\Category;
use App\Models\Damage;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\ProductDamageRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * @return array{0: Product, 1: array<string, mixed>}
 */
function createProductWithDualUnitInventory(int $availableStock): array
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

    return [$product->fresh(['inventory']), ['tenant' => $tenant, 'user' => $user]];
}

test('record damage reduces available stock and increases damaged for dual unit product', function () {
    [$product] = createProductWithDualUnitInventory(38);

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
        ->and($product->inventory?->available_stock)->toBe(24)
        ->and($product->inventory?->available_stock_in_text)->toBe('2 Dozon')
        ->and($product->inventory?->damaged)->toBe(14)
        ->and($product->inventory?->damaged_in_text)->toBe('1 Dozon 2 Pices');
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
    [$product] = createProductWithDualUnitInventory(38);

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
});

test('record damage throws when quantity exceeds available stock', function () {
    [$product] = createProductWithDualUnitInventory(10);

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
