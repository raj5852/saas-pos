<?php

use App\Filament\Resources\Damages\DamageResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\ProductDamageRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the damages list shows the product filter above the table', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    config(['app.env' => 'local']);

    $this->get(DamageResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Damages')
        ->assertSee('Select a product');
});

test('damages product filter keeps only matching damage rows', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);
    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);

    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
        'tenant_id' => $tenant->id,
    ]);
    $rice->inventory()->create($rice->openingInventoryAttributes(20, 0));

    $oil = Product::query()->create([
        'product_name' => 'Cooking Oil',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 20,
        'purchase_cost' => 15,
        'tenant_id' => $tenant->id,
    ]);
    $oil->inventory()->create($oil->openingInventoryAttributes(20, 0));

    $recorder = app(ProductDamageRecorder::class);
    $recorder->record($rice, [
        'product_id' => $rice->id,
        'main_unit_qty' => 2,
        'sub_unit_qty' => 0,
        'main_sub_qty' => 2,
        'main_sub_qty_in_text' => '2 Pices',
        'date' => now()->toDateString(),
        'note' => 'Rice spill',
    ]);
    $recorder->record($oil, [
        'product_id' => $oil->id,
        'main_unit_qty' => 1,
        'sub_unit_qty' => 0,
        'main_sub_qty' => 1,
        'main_sub_qty_in_text' => '1 Pices',
        'date' => now()->toDateString(),
        'note' => 'Oil leak',
    ]);

    config(['app.env' => 'local']);

    $this->get(DamageResource::getUrl('index').'?'.http_build_query([
        'filters' => [
            'product' => ['value' => (string) $rice->id],
        ],
    ]))
        ->assertOk()
        ->assertSee('Rice')
        ->assertSee('Rice spill')
        ->assertDontSee('Oil leak')
        ->assertDontSee('Cooking Oil');
});
