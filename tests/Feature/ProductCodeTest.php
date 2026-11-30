<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('product code auto generates when missing', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    $this->actingAs($user);

    $product = Product::query()->create([
        'product_name' => 'First',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    $length = Product::PRODUCT_CODE_LENGTH;

    expect($product->product_code)
        ->toBeString()
        ->toMatch('/^\d{'.$length.'}$/');
});

test('generated product codes are unique within a tenant', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    $this->actingAs($user);

    $first = Product::query()->create([
        'product_name' => 'First',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    $second = Product::query()->create([
        'product_name' => 'Second',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    expect($first->product_code)->not->toBe($second->product_code);
});

test('two tenants may use the same product code value', function () {
    $tenantA = Tenant::query()->create(['name' => 'Store A']);
    $tenantB = Tenant::query()->create(['name' => 'Store B']);
    $userA = User::factory()->create(['tenant_id' => $tenantA->id]);
    $userB = User::factory()->create(['tenant_id' => $tenantB->id]);
    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    $this->actingAs($userA);

    Product::query()->create([
        'product_name' => 'Tenant A product',
        'product_code' => '0000000001',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    $this->actingAs($userB);

    $productB = Product::query()->create([
        'product_name' => 'Tenant B product',
        'product_code' => '0000000001',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    expect($productB->product_code)->toBe('0000000001');
});
