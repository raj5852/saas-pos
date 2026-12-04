<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
});

test('updating a category image deletes the previous file', function () {
    Storage::disk('public')->put('categories/old.webp', 'old');
    Storage::disk('public')->put('categories/new.webp', 'new');

    $category = Category::query()->create([
        'name' => 'Grocery',
        'image' => 'categories/old.webp',
    ]);

    $category->update(['image' => 'categories/new.webp']);

    Storage::disk('public')->assertMissing('categories/old.webp');
    Storage::disk('public')->assertExists('categories/new.webp');
});

test('deleting a category removes its image file', function () {
    Storage::disk('public')->put('categories/photo.webp', 'data');

    $category = Category::query()->create([
        'name' => 'Grocery',
        'image' => 'categories/photo.webp',
    ]);

    $category->delete();

    Storage::disk('public')->assertMissing('categories/photo.webp');
});

test('deleting a brand removes its logo file', function () {
    Storage::disk('public')->put('brands/logo.webp', 'data');

    $brand = Brand::query()->create([
        'name' => 'Acme',
        'logo' => 'brands/logo.webp',
    ]);

    $brand->delete();

    Storage::disk('public')->assertMissing('brands/logo.webp');
});

test('updating settings logo deletes the previous file', function () {
    Storage::disk('public')->put('settings/old.webp', 'old');
    Storage::disk('public')->put('settings/new.webp', 'new');

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $setting = Setting::query()->create([
        'tenant_id' => $tenant->id,
        'logo' => 'settings/old.webp',
        'company_name' => 'Demo Co',
    ]);

    $setting->update(['logo' => 'settings/new.webp']);

    Storage::disk('public')->assertMissing('settings/old.webp');
    Storage::disk('public')->assertExists('settings/new.webp');
});

test('deleting a product removes its image file', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    Storage::disk('public')->put('products/item.webp', 'data');

    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);
    $unit = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);

    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 8,
        'product_image' => 'products/item.webp',
        'tenant_id' => $tenant->id,
    ]);

    $product->delete();

    Storage::disk('public')->assertMissing('products/item.webp');
});
