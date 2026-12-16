<?php

use App\Filament\Resources\Suppliers\SupplierResource;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the supplier list leaves out the default supplier', function () {
    $default = supplierWithPurchases($this, wallet: 0);
    $default->update(['is_default' => true, 'name' => 'Default Supplier']);

    Supplier::query()->create([
        'name' => 'Rahim Store',
        'wallet_balance' => 0,
    ]);

    $names = Supplier::query()->excludingDefault()->pluck('name')->all();

    expect($names)->toContain('Rahim Store')
        ->not->toContain('Default Supplier');
});

test('two purchases and a supplier baki raise the total due', function () {
    $supplier = supplierWithPurchases($this, wallet: -200);

    expect($supplier->phone)->toBe('01700000000')
        ->and($supplier->purchasePayable())->toBe(1500.0)
        ->and($supplier->purchasePaid())->toBe(900.0)
        ->and($supplier->purchaseDue())->toBe(600.0)
        ->and($supplier->totalDue())->toBe(800.0)
        ->and($supplier->totalDueLabel())->toBe('বাকি 800.00 BDT')
        ->and($supplier->openingWalletLabel())->toBe('বাকি 200.00 BDT');
});

test('a supplier advance is left out of the total due', function () {
    $supplier = supplierWithPurchases($this, wallet: 200);

    expect($supplier->purchaseDue())->toBe(600.0)
        ->and($supplier->totalDue())->toBe(600.0)
        ->and($supplier->totalDueLabel())->toBe('বাকি 600.00 BDT')
        ->and($supplier->openingWalletLabel())->toBe('অগ্রিম 200.00 BDT');
});

test('a supplier advance larger than the purchase due is left out of the total due', function () {
    $supplier = supplierWithPurchases($this, wallet: 700);

    expect($supplier->totalDue())->toBe(600.0)
        ->and($supplier->totalDueLabel())->toBe('বাকি 600.00 BDT')
        ->and($supplier->totalDueColor())->toBe('danger');
});

function supplierWithPurchases(object $test, float $wallet): Supplier
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'Rahim Store',
        'email' => 'rahim@example.com',
        'phone' => '01700000000',
        'address' => 'Dhaka',
        'wallet_balance' => $wallet,
    ]);

    Purchase::query()->create([
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'date' => now()->toDateString(),
        'payable' => 1000,
        'paid' => 400,
        'due' => 600,
        'is_opening' => false,
    ]);

    Purchase::query()->create([
        'supplier_id' => $supplier->id,
        'bill_no' => 2,
        'date' => now()->toDateString(),
        'payable' => 500,
        'paid' => 500,
        'due' => 0,
        'is_opening' => false,
    ]);

    return Supplier::query()
        ->withSum('purchases as purchase_payable', 'payable')
        ->withSum('purchases as purchase_paid', 'paid')
        ->withSum('purchases as purchase_due', 'due')
        ->findOrFail($supplier->id);
}

test('the suppliers table sums total due and leaves out advances the default supplier and other shops', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $rahim = Supplier::query()->create([
        'name' => 'Rahim Store',
        'wallet_balance' => -200,
    ]);
    Purchase::query()->create([
        'supplier_id' => $rahim->id,
        'bill_no' => 1,
        'date' => now()->toDateString(),
        'payable' => 1000,
        'paid' => 400,
        'due' => 600,
        'is_opening' => false,
    ]);

    $karim = Supplier::query()->create([
        'name' => 'Karim Traders',
        'wallet_balance' => 50,
    ]);
    Purchase::query()->create([
        'supplier_id' => $karim->id,
        'bill_no' => 2,
        'date' => now()->toDateString(),
        'payable' => 100,
        'paid' => 0,
        'due' => 100,
        'is_opening' => false,
    ]);

    Supplier::query()->create([
        'name' => 'Default Supplier',
        'is_default' => true,
        'wallet_balance' => -5000,
    ]);

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);

    Supplier::query()->create([
        'name' => 'Hidden Supplier',
        'wallet_balance' => -7000,
    ]);

    $this->actingAs($user);

    config(['app.env' => 'local']);

    $this->get(SupplierResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Rahim Store')
        ->assertSee('Karim Traders')
        ->assertSee('Total due')
        ->assertSee('900.00')
        ->assertDontSee('Default Supplier')
        ->assertDontSee('5,000.00')
        ->assertDontSee('5,900.00')
        ->assertDontSee('Hidden Supplier')
        ->assertDontSee('7,000.00');

    $this->get(SupplierResource::getUrl('index', [
        'filters' => [
            'supplier' => ['value' => $rahim->uuid],
        ],
    ]))
        ->assertOk()
        ->assertSee('Rahim Store')
        ->assertDontSee('Karim Traders')
        ->assertDontSee('900.00');
});
