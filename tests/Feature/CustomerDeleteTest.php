<?php

use App\Enums\TransitionType;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a customer with no sales and no money record can be deleted', function () {
    $customer = customerForDelete($this);

    expect($customer->deleteRefusal())->toBeNull();

    $customer->delete();

    expect(Customer::query()->count())->toBe(0);
});

test('the customer list leaves out the walk-in customer', function () {
    $walkIn = customerForDelete($this, ['is_default' => true, 'name' => 'Walk-in']);
    Customer::query()->create([
        'name' => 'Rahim',
        'wallet_balance' => 0,
    ]);

    $names = Customer::query()->excludingDefault()->pluck('name')->all();

    expect($names)->toContain('Rahim')
        ->not->toContain('Walk-in')
        ->and($walkIn->is_default)->toBeTrue();
});

test('the walk-in customer cannot be deleted', function () {
    $customer = customerForDelete($this, ['is_default' => true]);

    expect($customer->deleteRefusal())->toBe('Cannot delete: the walk-in customer cannot be deleted.');
    expect(Customer::query()->whereKey($customer->id)->exists())->toBeTrue();
});

test('a customer with a sale cannot be deleted', function () {
    $customer = customerForDelete($this);

    Order::query()->create([
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'date' => now()->toDateString(),
        'receivable' => 100,
        'paid' => 100,
        'due' => 0,
        'purchase_cost' => 0,
        'profit' => 0,
        'is_paid' => true,
    ]);

    expect($customer->deleteRefusal())->toBe('Cannot delete: this customer has a sale or a money record.');
    expect(Customer::query()->whereKey($customer->id)->exists())->toBeTrue();
});

test('a customer with a wallet record cannot be deleted', function () {
    $customer = customerForDelete($this, ['wallet_balance' => 50]);
    $customer->recordOpeningLedger();

    expect($customer->deleteRefusal())->toBe('Cannot delete: this customer has a sale or a money record.');
    expect(Customer::query()->whereKey($customer->id)->exists())->toBeTrue();
});

test('a customer with an account transition cannot be deleted', function () {
    $customer = customerForDelete($this);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 1000,
    ]);

    Transition::query()->create([
        'account_id' => $account->id,
        'date' => now()->toDateString(),
        'amount' => 50,
        'type' => TransitionType::Received,
        'transitionable_type' => $customer->getMorphClass(),
        'transitionable_id' => $customer->id,
    ]);

    expect($customer->deleteRefusal())->toBe('Cannot delete: this customer has a sale or a money record.')
        ->and(Customer::query()->whereKey($customer->id)->exists())->toBeTrue();
});

/**
 * @param  array<string, mixed>  $attributes
 */
function customerForDelete(object $test, array $attributes = []): Customer
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    return Customer::query()->create([
        'name' => 'Rahim',
        'wallet_balance' => 0,
        ...$attributes,
    ]);
}
