<?php

use App\Ai\Tools\LookupSummaryReportSummary;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Tools\Request;

uses(RefreshDatabase::class);

test('summary report lookup defaults to january through this month', function () {
    $this->travelTo('2026-03-15 10:00:00');

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);

    Order::query()->create([
        'date' => '2026-02-10',
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 120,
        'paid' => 120,
        'product_returned' => 20,
        'due' => 0,
        'purchase_cost' => 70,
        'profit' => 30,
        'is_paid' => true,
    ]);

    Order::query()->create([
        'date' => '2026-06-15',
        'customer_id' => $customer->id,
        'invoice_no' => 2,
        'discount_amount' => 0,
        'receivable' => 500,
        'paid' => 500,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 100,
        'profit' => 400,
        'is_paid' => true,
    ]);

    $result = (new LookupSummaryReportSummary)->handle(new Request);

    expect($result)
        ->toContain('Range: January 2026 – March 2026')
        ->toContain('Sale Amount: 100.00 BDT')
        ->toContain('Purchase Cost: 70.00 BDT')
        ->toContain('Sell Profit: 30.00 BDT')
        ->not->toContain('500.00 BDT');
});

test('summary report lookup refuses a month after this month', function () {
    $this->travelTo('2026-03-15 10:00:00');

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $result = (new LookupSummaryReportSummary)->handle(new Request([
        'start_month' => '2026-01',
        'end_month' => '2026-04',
    ]));

    expect($result)->toBe('A later month than this month cannot be chosen. Use Y-m, such as 2026-03.');
});

test('summary report lookup uses a named month range through this month', function () {
    $this->travelTo('2026-03-15 10:00:00');

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);

    Order::query()->create([
        'date' => '2026-03-02',
        'customer_id' => $customer->id,
        'invoice_no' => 3,
        'discount_amount' => 0,
        'receivable' => 80,
        'paid' => 80,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 50,
        'profit' => 30,
        'is_paid' => true,
    ]);

    $result = (new LookupSummaryReportSummary)->handle(new Request([
        'start_month' => '2026-03',
        'end_month' => '2026-03',
    ]));

    expect($result)
        ->toContain('Range: March 2026 – March 2026')
        ->toContain('Sale Amount: 80.00 BDT')
        ->toContain('Sell Profit: 30.00 BDT');
});

test('a staff user without summary report permission cannot read summary figures', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $staff = User::factory()->staff()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($staff);

    $result = (new LookupSummaryReportSummary)->handle(new Request);

    expect($result)->toBe('This user cannot open Summary Report. Do not share Summary Report figures. Tell the user to ask the shop owner.');
});
