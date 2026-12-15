<?php

use App\Enums\CustomerLedgerType;
use App\Enums\SupplierLedgerType;
use App\Enums\TransitionType;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Owner;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;

uses(RefreshDatabase::class);

test('receiving funds creates a received transition and updates owner invested', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $owner = Owner::query()->create(['name' => 'Karim', 'invested' => 0, 'withdrawn' => 0]);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 0,
    ]);

    $account->receiveFunds(250.50, 'Capital injection', $owner);

    $account->refresh();
    $owner->refresh();

    $transition = Transition::query()->where('type', TransitionType::Received)->first();

    expect($account->current_balance)->toBe('250.50')
        ->and($owner->invested)->toBe('250.50')
        ->and(Transition::query()->where('type', TransitionType::Received)->count())->toBe(1)
        ->and($transition?->transitionable?->is($owner))->toBeTrue();
});

test('withdrawing more than the current balance is refused', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $owner = Owner::query()->create(['name' => 'Karim', 'invested' => 0, 'withdrawn' => 0]);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 100,
    ]);

    expect(fn () => $account->withdrawFunds(150, null, $owner))
        ->toThrow(InvalidArgumentException::class, 'Insufficient balance.');

    expect($account->fresh()->current_balance)->toBe('100.00')
        ->and($owner->fresh()->withdrawn)->toBe('0.00');
});

test('creating an account with a negative opening balance is refused', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    expect(fn () => Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => -50,
    ]))->toThrow(InvalidArgumentException::class, 'Opening balance cannot be negative.');
});

test('withdrawing funds creates a spent transition and updates owner withdrawn', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $owner = Owner::query()->create(['name' => 'Karim', 'invested' => 0, 'withdrawn' => 0]);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 1000,
    ]);

    $account->withdrawFunds(300, 'Draw', $owner);

    $account->refresh();
    $owner->refresh();

    $transition = Transition::query()
        ->where('type', TransitionType::Spent)
        ->whereNotNull('transitionable_id')
        ->first();

    expect($account->current_balance)->toBe('700.00')
        ->and($owner->withdrawn)->toBe('300.00')
        ->and($transition?->transitionable?->is($owner))->toBeTrue();
});

test('transferring funds creates spent and received transitions on both accounts', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $source = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 1000,
    ]);

    $destination = Account::query()->create([
        'name' => 'Bank',
        'opening_balance' => 0,
    ]);

    $source->transferFundsTo($destination, 400, 'Move to bank');

    $source->refresh();
    $destination->refresh();

    expect($source->current_balance)->toBe('600.00')
        ->and($destination->current_balance)->toBe('400.00')
        ->and(Transition::query()->where('type', TransitionType::Spent)->where('account_id', $source->id)->count())->toBe(1)
        ->and(Transition::query()->where('type', TransitionType::Received)->where('account_id', $destination->id)->count())->toBe(1)
        ->and(Transition::query()->whereNotNull('transitionable_id')->count())->toBe(0);
});

test('paying a customer from an account lowers the advance and stores a spent transition', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Rahim',
        'wallet_balance' => -1000,
    ]);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 1000,
    ]);

    $account->settleCustomerWallet($customer, 'pay', 200, 'Returned advance');

    $customer->refresh();
    $account->refresh();

    $transition = Transition::query()
        ->where('type', TransitionType::Spent)
        ->where('account_id', $account->id)
        ->first();

    $ledger = $customer->ledgers()->first();

    expect($customer->wallet_balance)->toBe('-800.00')
        ->and($account->current_balance)->toBe('800.00')
        ->and($transition?->note)->toBe('Returned advance')
        ->and($transition?->transitionable?->is($customer))->toBeTrue()
        ->and($ledger?->type)->toBe(CustomerLedgerType::Payment)
        ->and($ledger?->credit)->toBe('200.00')
        ->and($ledger?->debit)->toBe('0.00')
        ->and($ledger?->note)->toBe('Returned advance')
        ->and($ledger?->ledgerable?->is($transition))->toBeTrue();
});

test('receiving customer cash lowers the due and stores a received transition', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Karim',
        'wallet_balance' => 50,
    ]);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 0,
    ]);

    $account->settleCustomerWallet($customer, 'received', 5);

    $customer->refresh();
    $account->refresh();

    $transition = Transition::query()
        ->where('type', TransitionType::Received)
        ->where('account_id', $account->id)
        ->first();

    $ledger = $customer->ledgers()->first();

    expect($customer->wallet_balance)->toBe('45.00')
        ->and($account->current_balance)->toBe('5.00')
        ->and($transition?->transitionable?->is($customer))->toBeTrue()
        ->and($ledger?->type)->toBe(CustomerLedgerType::Receipt)
        ->and($ledger?->debit)->toBe('5.00')
        ->and($ledger?->credit)->toBe('0.00')
        ->and($ledger?->ledgerable?->is($transition))->toBeTrue();
});

test('paying a supplier from an account lowers both balances and stores a spent transition', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'ABC Traders',
        'wallet_balance' => -1000,
    ]);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 1000,
    ]);

    $account->settleSupplierWallet($supplier, 'pay', 200, 'Paid against old bill');

    $supplier->refresh();
    $account->refresh();

    $transition = Transition::query()
        ->where('type', TransitionType::Spent)
        ->where('account_id', $account->id)
        ->first();

    $ledger = $supplier->ledgers()->first();

    expect($supplier->wallet_balance)->toBe('-800.00')
        ->and($account->current_balance)->toBe('800.00')
        ->and($transition?->amount)->toBe('200.00')
        ->and($transition?->note)->toBe('Paid against old bill')
        ->and($transition?->transitionable?->is($supplier))->toBeTrue()
        ->and($ledger?->type)->toBe(SupplierLedgerType::Payment)
        ->and($ledger?->debit)->toBe('200.00')
        ->and($ledger?->credit)->toBe('0.00')
        ->and($ledger?->ledgerable?->is($transition))->toBeTrue();
});

test('receiving supplier cash raises the account balance and lowers the supplier advance', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'Fresh Farm',
        'wallet_balance' => 1000,
    ]);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 100,
    ]);

    $account->settleSupplierWallet($supplier, 'received', 200, '   ');

    $supplier->refresh();
    $account->refresh();

    $transition = Transition::query()
        ->where('type', TransitionType::Received)
        ->where('account_id', $account->id)
        ->whereNotNull('transitionable_id')
        ->first();

    $ledger = $supplier->ledgers()->first();

    expect($supplier->wallet_balance)->toBe('800.00')
        ->and($account->current_balance)->toBe('300.00')
        ->and($transition?->note)->toBeNull()
        ->and($transition?->transitionable?->is($supplier))->toBeTrue()
        ->and($ledger?->type)->toBe(SupplierLedgerType::Receipt)
        ->and($ledger?->credit)->toBe('200.00')
        ->and($ledger?->debit)->toBe('0.00');
});

test('a zero supplier wallet amount does not move the account', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'ABC Traders',
        'wallet_balance' => -1000,
    ]);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 1000,
    ]);

    $account->settleSupplierWallet($supplier, 'pay', 0);

    $supplier->refresh();
    $account->refresh();

    expect($supplier->wallet_balance)->toBe('-1000.00')
        ->and($account->current_balance)->toBe('1000.00')
        ->and(Transition::query()->where('type', TransitionType::Spent)->count())->toBe(0)
        ->and($supplier->ledgers()->count())->toBe(0);
});

test('an unknown supplier wallet payment does not move the account', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'ABC Traders',
        'wallet_balance' => -1000,
    ]);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 1000,
    ]);

    expect(fn () => $account->settleSupplierWallet($supplier, 'refund', 10))
        ->toThrow(InvalidArgumentException::class);

    $supplier->refresh();
    $account->refresh();

    expect($supplier->wallet_balance)->toBe('-1000.00')
        ->and($account->current_balance)->toBe('1000.00');
});
