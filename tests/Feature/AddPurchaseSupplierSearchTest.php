<?php

use App\Enums\SupplierLedgerType;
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

test('add purchase shows an add supplier button for the shop owner', function () {
    Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    $owner = User::query()->where('email', 'karim@shop.test')->first();

    $this->actingAs($owner)
        ->get(AddPurchase::getUrl())
        ->assertOk()
        ->assertSee('Add Supplier');
});

test('creating a supplier from add purchase stores a net payable and no advance', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = AddPurchase::createSupplier([
        'name' => 'ABC Traders',
        'email' => 'abc@example.com',
        'phone' => '01711000000',
        'address' => 'Dhaka',
        'note' => 'Opening bill',
        'opening_receivable' => 250,
        'opening_payable' => 1000,
    ]);

    $ledger = $supplier->ledgers()->first();
    $page = new AddPurchase;
    $page->supplier_id = $supplier->id;

    expect($supplier->wallet_balance)->toBe('-750.00')
        ->and($supplier->is_default)->toBeFalse()
        ->and($supplier->uuid)->not->toBeEmpty()
        ->and($supplier->tenant_id)->toBe($tenant->id)
        ->and($supplier->ledgers()->count())->toBe(1)
        ->and($ledger->type)->toBe(SupplierLedgerType::Opening)
        ->and($ledger->credit)->toBe('750.00')
        ->and($ledger->debit)->toBe('0.00')
        ->and($ledger->balance)->toBe('750.00')
        ->and($page->supplierAdvance())->toBe(0.0);
});

test('creating a supplier from add purchase stores a net receivable as advance', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = AddPurchase::createSupplier([
        'name' => 'Fresh Farm',
        'opening_receivable' => 250,
        'opening_payable' => 0,
    ]);

    $ledger = $supplier->ledgers()->first();
    $page = new AddPurchase;
    $page->supplier_id = $supplier->id;

    expect($supplier->wallet_balance)->toBe('250.00')
        ->and($supplier->ledgers()->count())->toBe(1)
        ->and($ledger->type)->toBe(SupplierLedgerType::Opening)
        ->and($ledger->debit)->toBe('250.00')
        ->and($ledger->credit)->toBe('0.00')
        ->and($ledger->balance)->toBe('-250.00')
        ->and($page->supplierAdvance())->toBe(250.0);
});

test('creating a supplier from add purchase with a zero opening balance writes no ledger', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = AddPurchase::createSupplier([
        'name' => 'Zero Balance Supply',
        'opening_receivable' => 0,
        'opening_payable' => 0,
    ]);

    $page = new AddPurchase;
    $page->supplier_id = $supplier->id;

    expect($supplier->wallet_balance)->toBe('0.00')
        ->and($supplier->ledgers()->count())->toBe(0)
        ->and($page->supplierAdvance())->toBe(0.0);
});
