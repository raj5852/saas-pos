<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('two sales and a positive wallet add up to the total due', function () {
    $customer = customerWithSales($this, wallet: 200);

    expect($customer->phone)->toBe('01700000000')
        ->and($customer->saleReceivable())->toBe(1500.0)
        ->and($customer->salePaid())->toBe(900.0)
        ->and($customer->saleDue())->toBe(600.0)
        ->and($customer->totalDue())->toBe(800.0)
        ->and($customer->totalDueLabel())->toBe('বাকি 800.00 BDT')
        ->and($customer->openingWalletLabel())->toBe('বাকি 200.00 BDT');
});

test('a customer advance is left out of the total due', function () {
    $customer = customerWithSales($this, wallet: -200);

    expect($customer->saleDue())->toBe(600.0)
        ->and($customer->totalDue())->toBe(600.0)
        ->and($customer->totalDueLabel())->toBe('বাকি 600.00 BDT')
        ->and($customer->openingWalletLabel())->toBe('অগ্রিম 200.00 BDT');
});

test('a customer advance larger than the sale due is left out of the total due', function () {
    $customer = customerWithSales($this, wallet: -700);

    expect($customer->totalDue())->toBe(600.0)
        ->and($customer->totalDueLabel())->toBe('বাকি 600.00 BDT')
        ->and($customer->totalDueColor())->toBe('danger');
});

function customerWithSales(object $test, float $wallet): Customer
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Rahim',
        'email' => 'rahim@example.com',
        'phone' => '01700000000',
        'address' => 'Dhaka',
        'wallet_balance' => $wallet,
    ]);

    Order::query()->create([
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'date' => now()->toDateString(),
        'receivable' => 1000,
        'paid' => 400,
        'due' => 600,
        'purchase_cost' => 0,
        'profit' => 0,
        'is_paid' => false,
    ]);

    Order::query()->create([
        'customer_id' => $customer->id,
        'invoice_no' => 2,
        'date' => now()->toDateString(),
        'receivable' => 500,
        'paid' => 500,
        'due' => 0,
        'purchase_cost' => 0,
        'profit' => 0,
        'is_paid' => true,
    ]);

    return Customer::query()
        ->withSum('orders as sale_receivable', 'receivable')
        ->withSum('orders as sale_paid', 'paid')
        ->withSum('orders as sale_due', 'due')
        ->findOrFail($customer->id);
}
