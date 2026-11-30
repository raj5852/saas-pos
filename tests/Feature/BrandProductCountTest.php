<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a brand counts only its own products', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $acme = Brand::query()->create([
        'name' => 'Acme',
        'descriptin' => 'Household goods',
    ]);
    Brand::query()->create(['name' => 'Empty']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'brand_id' => $acme->id,
        'unit_id' => $unit->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    Product::query()->create([
        'product_name' => 'Flour',
        'category_id' => $category->id,
        'brand_id' => $acme->id,
        'unit_id' => $unit->id,
        'sale_price' => 12,
        'purchase_cost' => 6,
    ]);

    $counts = Brand::query()->withCount('products')->pluck('products_count', 'name');

    expect($counts['Acme'])->toBe(2)
        ->and($counts['Empty'])->toBe(0)
        ->and($acme->descriptin)->toBe('Household goods');
});

test('a brand product count excludes another tenant', function () {
    $tenantA = Tenant::query()->create(['name' => 'Store A']);
    $tenantB = Tenant::query()->create(['name' => 'Store B']);
    $userA = User::factory()->create(['tenant_id' => $tenantA->id]);
    $userB = User::factory()->create(['tenant_id' => $tenantB->id]);

    $this->actingAs($userA);

    $brandA = Brand::query()->create(['name' => 'Acme']);
    $categoryA = Category::query()->create(['name' => 'Grocery']);
    $unitA = Unit::query()->create(['unit_name' => 'Pices']);

    Product::query()->create([
        'product_name' => 'Store A rice',
        'category_id' => $categoryA->id,
        'brand_id' => $brandA->id,
        'unit_id' => $unitA->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    $this->actingAs($userB);

    $brandB = Brand::query()->create(['name' => 'Acme']);
    $categoryB = Category::query()->create(['name' => 'Grocery']);
    $unitB = Unit::query()->create(['unit_name' => 'Pices']);

    Product::query()->create([
        'product_name' => 'Store B rice',
        'category_id' => $categoryB->id,
        'brand_id' => $brandB->id,
        'unit_id' => $unitB->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    $this->actingAs($userA);

    $count = Brand::query()
        ->where('name', 'Acme')
        ->withCount('products')
        ->value('products_count');

    expect($count)->toBe(1);
});
