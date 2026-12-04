<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a brand used on a product cannot be deleted', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $brand = Brand::query()->create(['name' => 'Acme']);
    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);
    $unit = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);

    Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 5,
        'tenant_id' => $tenant->id,
    ]);

    expect($brand->deleteRefusal())->toBe('Cannot delete: this brand is used on a product.')
        ->and(Brand::query()->whereKey($brand->id)->exists())->toBeTrue();
});

test('a brand with no products can be deleted', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $brand = Brand::query()->create(['name' => 'Unused']);

    expect($brand->deleteRefusal())->toBeNull();

    $brand->delete();

    expect(Brand::query()->whereKey($brand->id)->exists())->toBeFalse();
});
