<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('opening inventory converts main and sub stock with sub unit pricing', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $pieces = Unit::query()->create(['unit_name' => 'Pices']);
    $dozen = Unit::query()->create([
        'unit_name' => 'Dozon',
        'related_to_unit' => $pieces->id,
        'operator' => '*',
        'related_by_value' => 12,
    ]);
    $category = Category::query()->create(['name' => 'Grocery']);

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

    $inventory = $product->openingInventoryAttributes(mainOpening: 2, subOpening: 14);

    expect($inventory['available_stock'])->toBe(38)
        ->and($inventory['available_stock_in_text'])->toBe('3 Dozon 2 Pices')
        ->and($inventory['purchased'])->toBe(38)
        ->and($inventory['purchased_in_text'])->toBe('3 Dozon 2 Pices')
        ->and($inventory['sold'])->toBe(0)
        ->and($inventory['returned'])->toBe(0)
        ->and($inventory['damaged'])->toBe(0)
        ->and($inventory['sale_value'])->toBe(158.33)
        ->and($inventory['purchase_value'])->toBe(126.67);
});

test('opening inventory value uses main price and total sub units to avoid rounded sub price error', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $pieces = Unit::query()->create(['unit_name' => 'Pices']);
    $dozen = Unit::query()->create([
        'unit_name' => 'Dozon',
        'related_to_unit' => $pieces->id,
        'operator' => '*',
        'related_by_value' => 12,
    ]);
    $category = Category::query()->create(['name' => 'Grocery']);

    $product = Product::query()->create([
        'product_name' => 'Test product',
        'category_id' => $category->id,
        'unit_id' => $dozen->id,
        'sub_unit' => $pieces->id,
        'main_unit_name' => 'Dozon',
        'sub_unit_name' => 'Pices',
        'unit_operator' => '*',
        'related_by_value' => 12,
        'sale_price' => 100,
        'sub_unit_sale_price' => 8.33,
        'purchase_cost' => 80,
        'tenant_id' => $tenant->id,
    ]);

    $inventory = $product->openingInventoryAttributes(mainOpening: 0, subOpening: 24);

    expect($inventory['sale_value'])->toBe(200.0)
        ->and($inventory['purchase_value'])->toBe(160.0);
});

test('calculates sub unit sale price from main sale price and conversion factor', function () {
    expect(Product::calculateSubUnitSalePrice(100, 12))->toBe(8.33)
        ->and(Product::calculateSubUnitSalePrice(50, 12))->toBe(4.17)
        ->and(Product::calculateSubUnitSalePrice(100, null))->toBeNull();
});

test('opening inventory uses main unit only when no sub unit snapshot', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $kg = Unit::query()->create(['unit_name' => 'kg']);
    $category = Category::query()->create(['name' => 'Grocery']);

    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $kg->id,
        'main_unit_name' => 'kg',
        'sale_price' => 100,
        'purchase_cost' => 80,
        'tenant_id' => $tenant->id,
    ]);

    $inventory = $product->openingInventoryAttributes(mainOpening: 5, subOpening: 0);

    expect($inventory['available_stock'])->toBe(5)
        ->and($inventory['available_stock_in_text'])->toBe('5 kg')
        ->and($inventory['sale_value'])->toBe(500.0)
        ->and($inventory['purchase_value'])->toBe(400.0);
});
