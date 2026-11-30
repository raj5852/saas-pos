<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a category counts only its own products', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $grocery = Category::query()->create(['name' => 'Grocery']);
    Category::query()->create(['name' => 'Empty']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $grocery->id,
        'unit_id' => $unit->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    Product::query()->create([
        'product_name' => 'Flour',
        'category_id' => $grocery->id,
        'unit_id' => $unit->id,
        'sale_price' => 12,
        'purchase_cost' => 6,
    ]);

    $counts = Category::query()->withCount('products')->pluck('products_count', 'name');

    expect($counts['Grocery'])->toBe(2)
        ->and($counts['Empty'])->toBe(0);
});

test('a category product count excludes another tenant', function () {
    $tenantA = Tenant::query()->create(['name' => 'Store A']);
    $tenantB = Tenant::query()->create(['name' => 'Store B']);
    $userA = User::factory()->create(['tenant_id' => $tenantA->id]);
    $userB = User::factory()->create(['tenant_id' => $tenantB->id]);

    $this->actingAs($userA);

    $categoryA = Category::query()->create(['name' => 'Grocery']);
    $unitA = Unit::query()->create(['unit_name' => 'Pices']);

    Product::query()->create([
        'product_name' => 'Store A rice',
        'category_id' => $categoryA->id,
        'unit_id' => $unitA->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    $this->actingAs($userB);

    $categoryB = Category::query()->create(['name' => 'Grocery']);
    $unitB = Unit::query()->create(['unit_name' => 'Pices']);

    Product::query()->create([
        'product_name' => 'Store B rice',
        'category_id' => $categoryB->id,
        'unit_id' => $unitB->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    $this->actingAs($userA);

    $count = Category::query()
        ->where('name', 'Grocery')
        ->withCount('products')
        ->value('products_count');

    expect($count)->toBe(1);
});
