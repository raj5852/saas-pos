<?php

use App\Filament\Pages\CustomerDueReport;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('customer due report lists only customers with invoice or wallet due', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    Customer::query()->create([
        'name' => 'Walk-in customer',
        'wallet_balance' => 0,
        'is_default' => true,
    ]);

    $dueCustomer = Customer::query()->create([
        'name' => 'Karim Traders',
        'email' => 'karim@example.com',
        'phone' => '01711111111',
        'address' => 'Dhaka',
        'wallet_balance' => 150,
    ]);

    Customer::query()->create([
        'name' => 'Paid Up Ltd',
        'wallet_balance' => -100,
    ]);

    Order::query()->create([
        'customer_id' => $dueCustomer->id,
        'invoice_no' => 1,
        'date' => now()->toDateString(),
        'receivable' => 1000,
        'paid' => 700,
        'due' => 300,
        'purchase_cost' => 0,
        'profit' => 0,
        'is_paid' => false,
    ]);

    $listed = CustomerDueReport::dueCustomersQuery()->get();

    expect($listed)->toHaveCount(1)
        ->and($listed->first()->name)->toBe('Karim Traders')
        ->and($listed->first()->saleDue())->toBe(300.0)
        ->and($listed->first()->directDue())->toBe(150.0)
        ->and($listed->first()->totalDue())->toBe(450.0);

    config(['app.env' => 'local']);

    $this->get(CustomerDueReport::getUrl())
        ->assertSuccessful()
        ->assertSee('Customer Due Report')
        ->assertSee('Invoice due')
        ->assertSee('Karim Traders')
        ->assertSee('01711111111')
        ->assertDontSee('Paid Up Ltd')
        ->assertDontSee('Walk-in customer');
});
