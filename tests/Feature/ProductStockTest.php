<?php

use App\Filament\Pages\ProductStock;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the stock page lists products with filters above the table', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $grocery = Category::query()->create(['name' => 'Grocery']);
    $snacks = Category::query()->create(['name' => 'Snacks']);
    $acme = Brand::query()->create(['name' => 'Acme']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $rice = Product::query()->create([
        'product_code' => 'RICE-001',
        'product_name' => 'Rice',
        'category_id' => $grocery->id,
        'brand_id' => $acme->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);
    $rice->inventory()->create($rice->openingInventoryAttributes(5, 0));

    Product::query()->create([
        'product_code' => 'OIL-99',
        'product_name' => 'Oil',
        'category_id' => $snacks->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 20,
        'purchase_cost' => 15,
    ]);

    config(['app.env' => 'local']);

    $this->get(ProductStock::getUrl())
        ->assertOk()
        ->assertSee('Stock')
        ->assertSee('Select a product')
        ->assertSee('Product code')
        ->assertSee('Product name')
        ->assertSee('Select category')
        ->assertSee('Select brand')
        ->assertSee('Rice')
        ->assertSee('Oil');
});

test('stock filters keep the matching product code name category and brand', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $grocery = Category::query()->create(['name' => 'Grocery']);
    $snacks = Category::query()->create(['name' => 'Snacks']);
    $acme = Brand::query()->create(['name' => 'Acme']);
    $other = Brand::query()->create(['name' => 'Other']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    $rice = Product::query()->create([
        'product_code' => 'RICE-001',
        'product_name' => 'Rice',
        'category_id' => $grocery->id,
        'brand_id' => $acme->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);

    $oil = Product::query()->create([
        'product_code' => 'OIL-99',
        'product_name' => 'Cooking Oil',
        'category_id' => $snacks->id,
        'brand_id' => $other->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 20,
        'purchase_cost' => 15,
    ]);

    config(['app.env' => 'local']);

    $this->get(ProductStock::getUrl().'?'.http_build_query([
        'filters' => [
            'product' => ['value' => (string) $rice->id],
        ],
    ]))
        ->assertOk()
        ->assertSee('Rice')
        ->assertDontSee('Cooking Oil');

    $this->get(ProductStock::getUrl().'?'.http_build_query([
        'filters' => [
            'product_code' => ['value' => 'RICE-001'],
        ],
    ]))
        ->assertOk()
        ->assertSee('Rice')
        ->assertDontSee('Cooking Oil');

    $this->get(ProductStock::getUrl().'?'.http_build_query([
        'filters' => [
            'product_name' => ['value' => 'Cooking'],
        ],
    ]))
        ->assertOk()
        ->assertSee('Cooking Oil')
        ->assertDontSee('>Rice<', false);

    $this->get(ProductStock::getUrl().'?'.http_build_query([
        'filters' => [
            'category' => ['value' => (string) $snacks->id],
        ],
    ]))
        ->assertOk()
        ->assertSee('Cooking Oil')
        ->assertDontSee('>Rice<', false);

    $this->get(ProductStock::getUrl().'?'.http_build_query([
        'filters' => [
            'brand' => ['value' => (string) $acme->id],
        ],
    ]))
        ->assertOk()
        ->assertSee('Rice')
        ->assertDontSee('Cooking Oil');
});
