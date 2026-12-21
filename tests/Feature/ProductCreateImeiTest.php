<?php

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('has imei checkbox shows only when the shop enables imei', function () {
    Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    $owner = User::query()->where('email', 'karim@shop.test')->first();

    $this->actingAs($owner);

    config(['app.env' => 'local']);

    $this->get(ProductResource::getUrl('create'))
        ->assertOk()
        ->assertDontSee('Has IMEI');

    Setting::current()->update(['has_imei' => true]);

    $this->get(ProductResource::getUrl('create'))
        ->assertOk()
        ->assertSee('Has IMEI');
});

test('product create with has imei uses the default unit and zero opening stock', function () {
    Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    $owner = User::query()->where('email', 'karim@shop.test')->first();

    $this->actingAs($owner);

    Setting::current()->update(['has_imei' => true]);

    $category = Category::query()->create(['name' => 'Phones']);
    $pieces = Unit::query()->where('is_default', true)->firstOrFail();
    $dozon = Unit::query()->create([
        'unit_name' => 'Dozon',
        'related_to_unit' => $pieces->id,
        'operator' => '*',
        'related_by_value' => 12,
    ]);

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'product_name' => 'Samsung A05',
            'product_code' => '1000000001',
            'category_id' => $category->id,
            'sale_price' => 15000,
            'purchase_cost' => 12000,
            'unit_id' => $dozon->id,
            'has_imei' => true,
            'first_opening_stock' => 99,
        ])
        ->call('create')
        ->assertNotified();

    $product = Product::query()->first();

    expect($product)->not->toBeNull()
        ->and($product->has_imei)->toBeTrue()
        ->and($product->has_variant)->toBeFalse()
        ->and($product->unit_id)->toBe($pieces->id)
        ->and($product->main_unit_name)->toBe('Pices')
        ->and($product->sub_unit)->toBeNull()
        ->and($product->inventory?->available_stock)->toBe(0);
});

test('new products default has variant and has imei to false', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    $this->actingAs($user);

    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    expect($product->has_variant)->toBeFalse()
        ->and($product->has_imei)->toBeFalse();
});
