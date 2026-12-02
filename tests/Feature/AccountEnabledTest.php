<?php

use App\Models\Account;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;

uses(RefreshDatabase::class);

test('a new account is enabled', function () {
    accountShop($this);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 10,
    ]);

    expect($account->is_enabled)->toBeTrue()
        ->and(Account::selectableOptions())->toContain('Cash');
});

test('a disabled account is left out of the payment list', function () {
    accountShop($this);

    $cash = Account::query()->create(['name' => 'Cash', 'opening_balance' => 100]);
    $bank = Account::query()->create(['name' => 'Bank', 'opening_balance' => 100]);

    $bank->disable();

    expect(Account::selectableOptions())->toContain('Cash')
        ->not->toContain('Bank')
        ->and($bank->fresh()->is_enabled)->toBeFalse()
        ->and($cash->fresh()->is_enabled)->toBeTrue();
});

test('the last enabled account cannot be disabled', function () {
    accountShop($this);

    $cash = Account::query()->create(['name' => 'Cash', 'opening_balance' => 100]);
    $bank = Account::query()->create(['name' => 'Bank', 'opening_balance' => 100]);
    $bank->disable();

    expect(fn () => $cash->disable())->toThrow(InvalidArgumentException::class, 'At least one account must stay enabled.');

    expect($cash->fresh()->is_enabled)->toBeTrue();
});

test('a purchase payment on a disabled account is refused', function () {
    accountShop($this);

    $cash = Account::query()->create(['name' => 'Cash', 'opening_balance' => 1000]);
    $bank = Account::query()->create(['name' => 'Bank', 'opening_balance' => 1000]);
    $bank->disable();

    $supplier = Supplier::query()->create([
        'name' => 'Rahim Store',
        'wallet_balance' => 0,
    ]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 120,
        'purchase_cost' => 100,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(0, 0));

    expect(fn () => Purchase::record(
        supplier: $supplier,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 5,
            'qty_in_text' => '5 Pices',
            'purchase_rate' => 100,
            'net_purchase_rate' => 500,
        ]],
        payments: [['account_id' => $bank->id, 'amount' => 500]],
        walletPaid: 0,
        note: null,
    ))->toThrow(InvalidArgumentException::class, 'Please select a transaction account');

    expect(Purchase::query()->count())->toBe(0)
        ->and($product->inventory?->fresh()?->available_stock)->toBe(0)
        ->and($bank->fresh()->current_balance)->toBe('1000.00')
        ->and($cash->fresh()->current_balance)->toBe('1000.00');
});

function accountShop(object $test): void
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $test->actingAs($user);
}
