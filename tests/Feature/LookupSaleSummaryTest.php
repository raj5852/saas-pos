<?php

use App\Ai\Tools\LookupSaleSummary;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Tools\Request;

uses(RefreshDatabase::class);

test('an invoice lookup includes product returned and net sale after returns', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);

    Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customer->id,
        'invoice_no' => 12,
        'discount_amount' => 0,
        'receivable' => 180,
        'paid' => 150,
        'product_returned' => 5,
        'due' => 30,
        'purchase_cost' => 100,
        'profit' => 75,
        'is_paid' => false,
    ]);

    $result = (new LookupSaleSummary)->handle(new Request(['invoice_no' => 12]));

    expect($result)
        ->toContain('Sale invoice 12:')
        ->toContain('Receivable: 180.00 BDT')
        ->toContain('Product Returned: 5.00 BDT')
        ->toContain('Net sale: 175.00 BDT')
        ->toContain('Paid: 150.00 BDT')
        ->toContain('Due: 30.00 BDT')
        ->toContain('Profit: 75.00 BDT');
});

test('an invoice lookup keeps the minus sign on a negative profit', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);

    Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customer->id,
        'invoice_no' => 13,
        'discount_amount' => 0,
        'receivable' => 80,
        'paid' => 80,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 100,
        'profit' => -20,
        'is_paid' => true,
    ]);

    $result = (new LookupSaleSummary)->handle(new Request(['invoice_no' => 13]));

    expect($result)->toContain('Profit: -20.00 BDT');
});

test('a sales summary subtracts returns from sold today and total sold', function () {
    $this->travelTo('2026-03-15 10:00:00');

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);

    Order::query()->create([
        'date' => '2026-03-15',
        'customer_id' => $customer->id,
        'invoice_no' => 14,
        'discount_amount' => 0,
        'receivable' => 180,
        'paid' => 180,
        'product_returned' => 30,
        'due' => 0,
        'purchase_cost' => 100,
        'profit' => 50,
        'is_paid' => true,
    ]);

    $result = (new LookupSaleSummary)->handle(new Request);

    expect($result)
        ->toContain('Sold Today: 150.00 BDT')
        ->toContain('Total Sold: 150.00 BDT')
        ->not->toContain('Sold Today: 180.00 BDT')
        ->not->toContain('Total Sold: 180.00 BDT');
});

test('an invoice lookup hides a sale from another shop', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);
    $this->actingAs($otherUser);

    $customer = Customer::query()->create(['name' => 'Other Customer']);

    Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customer->id,
        'invoice_no' => 12,
        'discount_amount' => 0,
        'receivable' => 90,
        'paid' => 90,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 40,
        'profit' => 50,
        'is_paid' => true,
    ]);

    $this->actingAs($user);

    $result = (new LookupSaleSummary)->handle(new Request(['invoice_no' => 12]));

    expect($result)->toBe('No sale matched invoice 12.');
});

test('a staff user without sales permission cannot read an invoice total', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $staff = User::factory()->staff()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($staff);

    $result = (new LookupSaleSummary)->handle(new Request(['invoice_no' => 12]));

    expect($result)->toBe('This user cannot open Sales. Do not share sales figures. Tell the user to ask the shop owner.');
});
