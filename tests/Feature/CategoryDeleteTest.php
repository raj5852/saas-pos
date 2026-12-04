<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a category used on a product cannot be deleted', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);

    Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 5,
        'tenant_id' => $tenant->id,
    ]);

    expect($category->deleteRefusal())->toBe('Cannot delete: this category is used on a product.')
        ->and(Category::query()->whereKey($category->id)->exists())->toBeTrue();
});

test('a category with no products can be deleted', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $category = Category::query()->create(['name' => 'Unused']);

    expect($category->deleteRefusal())->toBeNull();

    $category->delete();

    expect(Category::query()->whereKey($category->id)->exists())->toBeFalse();
});
