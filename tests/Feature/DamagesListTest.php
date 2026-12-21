<?php

use App\Filament\Resources\Damages\DamageResource;
use App\Models\Account;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\Supplier;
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
        ->assertSee('Select a product')
        ->assertDontSee('fi-ta-header-cell-product-imeis.imei')
        ->assertDontSee('tableFiltersForm.imei');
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

test('the damages list shows imeis from the damage relationship', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);
    Setting::current()->update(['has_imei' => true]);

    $supplier = Supplier::query()->create(['name' => 'Phone Supplier', 'wallet_balance' => 0]);
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 50000]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Phones']);
    $product = Product::query()->create([
        'product_name' => 'Samsung A05',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 15000,
        'purchase_cost' => 10000,
        'has_imei' => true,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(0, 0));

    Purchase::record(
        supplier: $supplier,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 2,
            'qty_in_text' => '2 Pices',
            'purchase_rate' => 10000,
            'net_purchase_rate' => 20000,
            'imeis' => ['111111111111111', '222222222222222'],
        ]],
        payments: [['account_id' => $account->id, 'amount' => 20000]],
        walletPaid: 0,
        note: null,
    );

    app(ProductDamageRecorder::class)->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 2,
        'sub_unit_qty' => null,
        'main_sub_qty' => 2,
        'main_sub_qty_in_text' => '2 Pices',
        'date' => now()->toDateString(),
        'note' => 'Cracked screens',
        'imeis' => ['111111111111111', '222222222222222'],
    ]);

    config(['app.env' => 'local']);

    $this->get(DamageResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Samsung A05')
        ->assertSee('111111111111111')
        ->assertSee('222222222222222')
        ->assertSee('Cracked screens')
        ->assertSee('IMEI')
        ->assertSee('fi-ta-header-cell-product-imeis.imei')
        ->assertSee('tableFiltersForm.imei');
});

test('damages imei filter keeps only matching damage rows', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);
    Setting::current()->update(['has_imei' => true]);

    $supplier = Supplier::query()->create(['name' => 'Phone Supplier', 'wallet_balance' => 0]);
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 50000]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Phones']);
    $phone = Product::query()->create([
        'product_name' => 'Samsung A05',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 15000,
        'purchase_cost' => 10000,
        'has_imei' => true,
    ]);
    $phone->inventory()->create($phone->openingInventoryAttributes(0, 0));
    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);
    $rice->inventory()->create($rice->openingInventoryAttributes(20, 0));

    Purchase::record(
        supplier: $supplier,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $phone->id,
            'quantity_in_sub_units' => 1,
            'qty_in_text' => '1 Pices',
            'purchase_rate' => 10000,
            'net_purchase_rate' => 10000,
            'imeis' => ['111111111111111'],
        ]],
        payments: [['account_id' => $account->id, 'amount' => 10000]],
        walletPaid: 0,
        note: null,
    );

    $recorder = app(ProductDamageRecorder::class);
    $recorder->record($phone, [
        'product_id' => $phone->id,
        'main_unit_qty' => 1,
        'sub_unit_qty' => null,
        'main_sub_qty' => 1,
        'main_sub_qty_in_text' => '1 Pices',
        'date' => now()->toDateString(),
        'note' => 'Cracked screen',
        'imeis' => ['111111111111111'],
    ]);
    $recorder->record($rice, [
        'product_id' => $rice->id,
        'main_unit_qty' => 1,
        'sub_unit_qty' => 0,
        'main_sub_qty' => 1,
        'main_sub_qty_in_text' => '1 Pices',
        'date' => now()->toDateString(),
        'note' => 'Rice spill',
    ]);

    config(['app.env' => 'local']);

    $this->get(DamageResource::getUrl('index').'?'.http_build_query([
        'filters' => [
            'imei' => ['imei' => '111111111111111'],
        ],
    ]))
        ->assertOk()
        ->assertSee('Samsung A05')
        ->assertSee('Cracked screen')
        ->assertDontSee('Rice spill')
        ->assertDontSee('Rice');
});
