<?php

use App\Enums\CustomerLedgerType;
use App\Enums\SupplierLedgerType;
use App\Enums\TransitionType;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Owner;
use App\Models\Purchase;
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

test('customer cash receive pays the oldest sale first and leaves no wallet row when the cash matches the dues', function () {
    [$customer, $account, $newer, $older] = customerWithTwoSaleDues($this);

    $account->settleCustomerWallet($customer, 'received', 600);

    $customer->refresh();
    $account->refresh();
    $older->refresh();
    $newer->refresh();

    expect((float) $older->due)->toBe(0.0)
        ->and($older->is_paid)->toBeTrue()
        ->and((float) $newer->due)->toBe(0.0)
        ->and($newer->is_paid)->toBeTrue()
        ->and($customer->wallet_balance)->toBe('0.00')
        ->and($account->current_balance)->toBe('600.00')
        ->and(Transition::query()->whereMorphedTo('transitionable', $customer)->count())->toBe(0)
        ->and(Transition::query()->whereMorphedTo('transitionable', $older)->count())->toBe(1)
        ->and(Transition::query()->whereMorphedTo('transitionable', $newer)->count())->toBe(1);
});

test('customer cash receive pays an older sale before a newer sale with a lower id', function () {
    [$customer, $account, $newer, $older] = customerWithTwoSaleDues($this);

    $account->settleCustomerWallet($customer, 'received', 400);

    $older->refresh();
    $newer->refresh();
    $customer->refresh();
    $account->refresh();

    expect((float) $older->paid)->toBe(300.0)
        ->and((float) $older->due)->toBe(0.0)
        ->and((float) $newer->paid)->toBe(100.0)
        ->and((float) $newer->due)->toBe(200.0)
        ->and($customer->wallet_balance)->toBe('0.00')
        ->and($account->current_balance)->toBe('400.00')
        ->and(Transition::query()->whereMorphedTo('transitionable', $customer)->count())->toBe(0);
});

test('customer cash receive stores only the leftover as advance', function () {
    [$customer, $account] = customerWithTwoSaleDues($this);

    $account->settleCustomerWallet($customer, 'received', 700);

    $customer->refresh();
    $account->refresh();

    expect((float) Order::query()->where('customer_id', $customer->id)->sum('due'))->toBe(0.0)
        ->and($customer->wallet_balance)->toBe('-100.00')
        ->and($account->current_balance)->toBe('700.00')
        ->and(Transition::query()->whereMorphedTo('transitionable', $customer)->count())->toBe(1)
        ->and((float) Transition::query()->whereMorphedTo('transitionable', $customer)->value('amount'))->toBe(100.0);
});

test('customer cash receive first clears sale due and then an existing baki wallet', function () {
    [$customer, $account] = customerWithTwoSaleDues($this, wallet: 200);

    $account->settleCustomerWallet($customer, 'received', 800);

    $customer->refresh();
    $account->refresh();

    expect((float) Order::query()->sum('due'))->toBe(0.0)
        ->and($customer->wallet_balance)->toBe('0.00')
        ->and($account->current_balance)->toBe('800.00');
});

test('customer cash pay does not clear sale due', function () {
    [$customer, $account, $newer, $older] = customerWithTwoSaleDues($this);

    $account->settleCustomerWallet($customer, 'pay', 100);

    $customer->refresh();
    $older->refresh();
    $newer->refresh();

    expect((float) $older->due)->toBe(300.0)
        ->and((float) $newer->due)->toBe(300.0)
        ->and($customer->wallet_balance)->toBe('100.00')
        ->and(Transition::query()->whereMorphedTo('transitionable', $older)->count())->toBe(0);
});

test('supplier cash pay clears both purchase dues and leaves the wallet unchanged', function () {
    [$supplier, $account, $newer, $older] = supplierWithTwoPurchaseDues($this);

    $account->settleSupplierWallet($supplier, 'pay', 600);

    $supplier->refresh();
    $account->refresh();
    $older->refresh();
    $newer->refresh();

    expect((float) $older->due)->toBe(0.0)
        ->and((float) $older->paid)->toBe(300.0)
        ->and((float) $newer->due)->toBe(0.0)
        ->and((float) $newer->paid)->toBe(300.0)
        ->and($supplier->wallet_balance)->toBe('0.00')
        ->and($account->current_balance)->toBe('-600.00')
        ->and(Transition::query()->whereMorphedTo('transitionable', $supplier)->count())->toBe(0)
        ->and(Transition::query()->whereMorphedTo('transitionable', $older)->count())->toBe(1)
        ->and(Transition::query()->whereMorphedTo('transitionable', $newer)->count())->toBe(1);
});

test('supplier cash pay pays an older bill before a newer bill with a lower id', function () {
    [$supplier, $account, $newer, $older] = supplierWithTwoPurchaseDues($this);

    $account->settleSupplierWallet($supplier, 'pay', 400);

    $older->refresh();
    $newer->refresh();
    $supplier->refresh();
    $account->refresh();

    expect((float) $older->paid)->toBe(300.0)
        ->and((float) $older->due)->toBe(0.0)
        ->and((float) $newer->paid)->toBe(100.0)
        ->and((float) $newer->due)->toBe(200.0)
        ->and($supplier->wallet_balance)->toBe('0.00')
        ->and($account->current_balance)->toBe('-400.00')
        ->and(Transition::query()->whereMorphedTo('transitionable', $supplier)->count())->toBe(0);
});

test('supplier cash pay stores only the leftover as advance', function () {
    [$supplier, $account] = supplierWithTwoPurchaseDues($this);

    $account->settleSupplierWallet($supplier, 'pay', 700);

    $supplier->refresh();
    $account->refresh();

    expect((float) Purchase::query()->where('supplier_id', $supplier->id)->sum('due'))->toBe(0.0)
        ->and($supplier->wallet_balance)->toBe('100.00')
        ->and($account->current_balance)->toBe('-700.00')
        ->and(Transition::query()->whereMorphedTo('transitionable', $supplier)->count())->toBe(1)
        ->and((float) Transition::query()->whereMorphedTo('transitionable', $supplier)->value('amount'))->toBe(100.0);
});

test('supplier cash pay first clears purchase due and then an existing baki wallet', function () {
    [$supplier, $account] = supplierWithTwoPurchaseDues($this, wallet: -200);

    $account->settleSupplierWallet($supplier, 'pay', 800);

    $supplier->refresh();
    $account->refresh();

    expect((float) Purchase::query()->sum('due'))->toBe(0.0)
        ->and($supplier->wallet_balance)->toBe('0.00')
        ->and($account->current_balance)->toBe('-800.00');
});

test('supplier cash receive does not clear purchase due', function () {
    [$supplier, $account, $newer, $older] = supplierWithTwoPurchaseDues($this);

    $account->settleSupplierWallet($supplier, 'received', 100);

    $supplier->refresh();
    $older->refresh();
    $newer->refresh();

    expect((float) $older->due)->toBe(300.0)
        ->and((float) $newer->due)->toBe(300.0)
        ->and($supplier->wallet_balance)->toBe('-100.00')
        ->and(Transition::query()->whereMorphedTo('transitionable', $older)->count())->toBe(0);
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

/**
 * @return array{0: Customer, 1: Account, 2: Order, 3: Order}
 */
function customerWithTwoSaleDues(object $test, float $wallet = 0): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Karim',
        'wallet_balance' => $wallet,
    ]);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 0,
    ]);

    $newer = Order::query()->create([
        'customer_id' => $customer->id,
        'invoice_no' => 2,
        'date' => '2026-12-02',
        'receivable' => 300,
        'paid' => 0,
        'due' => 300,
        'purchase_cost' => 0,
        'profit' => 0,
        'is_paid' => false,
    ]);

    $older = Order::query()->create([
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'date' => '2026-11-01',
        'receivable' => 300,
        'paid' => 0,
        'due' => 300,
        'purchase_cost' => 0,
        'profit' => 0,
        'is_paid' => false,
    ]);

    return [$customer, $account, $newer, $older];
}

/**
 * @return array{0: Supplier, 1: Account, 2: Purchase, 3: Purchase}
 */
function supplierWithTwoPurchaseDues(object $test, float $wallet = 0): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'ABC Traders',
        'wallet_balance' => $wallet,
    ]);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 0,
    ]);

    $newer = Purchase::query()->create([
        'supplier_id' => $supplier->id,
        'bill_no' => 2,
        'date' => '2026-12-02',
        'payable' => 300,
        'paid' => 0,
        'due' => 300,
        'is_opening' => false,
    ]);

    $older = Purchase::query()->create([
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'date' => '2026-11-01',
        'payable' => 300,
        'paid' => 0,
        'due' => 300,
        'is_opening' => false,
    ]);

    return [$supplier, $account, $newer, $older];
}
