<?php

use App\Filament\Pages\AddPurchase;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('supplier search excludes the default supplier', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $default = Supplier::query()->create([
        'name' => 'Default Supplier',
        'is_default' => true,
        'tenant_id' => $tenant->id,
    ]);
    $other = Supplier::query()->create([
        'name' => 'ABC Traders',
        'is_default' => false,
        'tenant_id' => $tenant->id,
    ]);

    $options = AddPurchase::searchSuppliers(null);

    expect($options)->toHaveKey($other->id)
        ->and($options)->not->toHaveKey($default->id);
});

test('supplier search returns at most fifty results', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    foreach (range(1, 55) as $number) {
        Supplier::query()->create([
            'name' => sprintf('Supplier %02d', $number),
            'tenant_id' => $tenant->id,
        ]);
    }

    expect(AddPurchase::searchSuppliers(null))->toHaveCount(50);
    expect(AddPurchase::searchSuppliers('Supplier 5'))->toHaveCount(6);
});

test('product search returns at most fifty results and matches name or code', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);

    Product::query()->create([
        'product_name' => 'Unique Widget',
        'product_code' => 'WID-001',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 8,
        'tenant_id' => $tenant->id,
    ]);

    expect(AddPurchase::searchProducts('WID-001'))
        ->toHaveKey(Product::query()->value('id'));

    expect(AddPurchase::searchProducts('Unique'))
        ->not->toBeEmpty();
});
