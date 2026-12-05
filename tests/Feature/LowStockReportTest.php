<?php

use App\Filament\Pages\LowStockReport;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('low stock report lists only products at or below the settings threshold', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $setting = Setting::current();
    $setting->low_stock_quantity = 10;
    $setting->save();

    $grocery = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    $lowProduct = Product::query()->create([
        'product_code' => 'RICE-001',
        'product_name' => 'Rice',
        'category_id' => $grocery->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);
    $lowProduct->inventory()->create($lowProduct->openingInventoryAttributes(8, 0));

    $okProduct = Product::query()->create([
        'product_code' => 'OIL-99',
        'product_name' => 'Cooking Oil',
        'category_id' => $grocery->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 20,
        'purchase_cost' => 15,
    ]);
    $okProduct->inventory()->create($okProduct->openingInventoryAttributes(50, 0));

    $listed = LowStockReport::lowStockQuery()->get();

    expect($listed)->toHaveCount(1)
        ->and($listed->first()->product_name)->toBe('Rice');

    config(['app.env' => 'local']);

    $this->get(LowStockReport::getUrl())
        ->assertSuccessful()
        ->assertSee('Low Stock Report')
        ->assertSee('Available stock')
        ->assertSee('Sell value')
        ->assertSee('Rice')
        ->assertSee('Grocery')
        ->assertDontSee('Cooking Oil');
});

test('low stock report search matches product name', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $setting = Setting::current();
    $setting->low_stock_quantity = 100;
    $setting->save();

    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    foreach (['Rice', 'Salt'] as $name) {
        $product = Product::query()->create([
            'product_code' => strtoupper($name),
            'product_name' => $name,
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'main_unit_name' => 'Pices',
            'sale_price' => 10,
            'purchase_cost' => 8,
        ]);
        $product->inventory()->create($product->openingInventoryAttributes(5, 0));
    }

    config(['app.env' => 'local']);

    $this->get(LowStockReport::getUrl(['search' => 'Rice']))
        ->assertSuccessful()
        ->assertSee('Rice')
        ->assertDontSee('Salt');
});
