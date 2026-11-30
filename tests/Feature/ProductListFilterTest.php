<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;

uses(RefreshDatabase::class);

test('a text filter matches part of the field and leaves other products out', function (string $column, string $matching, string $other, string $term) {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    $matched = Product::query()->create([
        'product_name' => 'Matched',
        'product_code' => '1111111111',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
        'product_details' => 'Plain details',
        $column => $matching,
    ]);

    Product::query()->create([
        'product_name' => 'Other',
        'product_code' => '2222222222',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
        'product_details' => 'Different details',
        $column => $other,
    ]);

    expect(Product::query()->containing($column, $term)->pluck('id')->all())
        ->toBe([$matched->id]);
})->with([
    'product code' => ['product_code', '1111111111', '2222222222', '1111'],
    'product name' => ['product_name', 'Basmati Rice', 'Wheat Flour', 'Basmati'],
    'product details' => ['product_details', 'Packed in 5kg bags', 'Loose grain', '5kg'],
]);

test('a blank text filter does not hide products', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    Product::query()->create([
        'product_name' => 'Flour',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 12,
        'purchase_cost' => 6,
    ]);

    expect(Product::query()->containing('product_name', '   ')->count())->toBe(2);
});

test('a percent sign in the filter matches that character', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    Product::query()->create([
        'product_name' => '100% Milk',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    Product::query()->create([
        'product_name' => 'Water',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 8,
        'purchase_cost' => 4,
    ]);

    expect(Product::query()->containing('product_name', '%')->pluck('product_name')->all())
        ->toBe(['100% Milk']);
});

test('a text filter does not include another tenant product', function () {
    $tenantA = Tenant::query()->create(['name' => 'Store A']);
    $tenantB = Tenant::query()->create(['name' => 'Store B']);
    $userA = User::factory()->create(['tenant_id' => $tenantA->id]);
    $userB = User::factory()->create(['tenant_id' => $tenantB->id]);

    $this->actingAs($userA);

    $categoryA = Category::query()->create(['name' => 'Grocery']);
    $unitA = Unit::query()->create(['unit_name' => 'Pices']);
    $productA = Product::query()->create([
        'product_name' => 'Shared Soap',
        'category_id' => $categoryA->id,
        'unit_id' => $unitA->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    $this->actingAs($userB);

    $categoryB = Category::query()->create(['name' => 'Grocery']);
    $unitB = Unit::query()->create(['unit_name' => 'Pices']);
    Product::query()->create([
        'product_name' => 'Shared Soap',
        'category_id' => $categoryB->id,
        'unit_id' => $unitB->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    $this->actingAs($userA);

    expect(Product::query()->containing('product_name', 'Shared')->pluck('id')->all())
        ->toBe([$productA->id]);
});

test('an unsupported product filter column is rejected', function () {
    Product::query()->containing('tenant_id', '1');
})->throws(InvalidArgumentException::class);
