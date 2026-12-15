<?php

use App\Filament\Widgets\YearlyReportChart;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('yearly report totals purchases and sales by month for the current tenant', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $supplier = Supplier::query()->create(['name' => 'Rahim Traders']);

    Purchase::query()->create([
        'date' => '2026-08-10',
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'payable' => 15_000,
        'paid' => 15_000,
        'due' => 0,
        'is_opening' => false,
    ]);

    Order::query()->create([
        'date' => '2026-08-12',
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 23_500,
        'paid' => 23_500,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 10_000,
        'profit' => 13_500,
        'is_paid' => true,
    ]);

    $totals = YearlyReportChart::monthlyTotals(2026);

    expect($totals['purchased'][7])->toBe(15000.0)
        ->and($totals['sold'][7])->toBe(23500.0)
        ->and($totals['purchased'][0])->toBe(0.0)
        ->and($totals['sold'][5])->toBe(0.0);
});

test('yearly report monthly totals use one aggregate query per model', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    DB::enableQueryLog();

    YearlyReportChart::monthlyTotals(2026);

    expect(collect(DB::getQueryLog())->count())->toBe(2);
});

test('yearly report monthly totals ignore other tenants', function () {
    $tenantA = Tenant::query()->create(['name' => 'Shop A']);
    $tenantB = Tenant::query()->create(['name' => 'Shop B']);
    $userA = User::factory()->create(['tenant_id' => $tenantA->id]);

    $this->actingAs($userA);

    $customerA = Customer::query()->create(['name' => 'Customer A', 'tenant_id' => $tenantA->id]);
    $customerB = Customer::query()->create(['name' => 'Customer B', 'tenant_id' => $tenantB->id]);
    $supplierB = Supplier::query()->create(['name' => 'Supplier B', 'tenant_id' => $tenantB->id]);

    Order::query()->create([
        'date' => '2026-03-01',
        'customer_id' => $customerA->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 500,
        'paid' => 500,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 300,
        'profit' => 200,
        'is_paid' => true,
    ]);

    $this->actingAs(User::factory()->create(['tenant_id' => $tenantB->id]));

    Order::query()->create([
        'date' => '2026-03-01',
        'customer_id' => $customerB->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 90_000,
        'paid' => 90_000,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 50_000,
        'profit' => 40_000,
        'is_paid' => true,
    ]);

    Purchase::query()->create([
        'tenant_id' => $tenantB->id,
        'date' => '2026-03-01',
        'supplier_id' => $supplierB->id,
        'bill_no' => 1,
        'payable' => 90_000,
        'paid' => 90_000,
        'due' => 0,
        'is_opening' => false,
    ]);

    $this->actingAs($userA);

    $totals = YearlyReportChart::monthlyTotals(2026);

    expect($totals['sold'][2])->toBe(500.0)
        ->and($totals['purchased'][2])->toBe(0.0);
});

test('yearly report sold amount subtracts returns', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);

    Order::query()->create([
        'date' => '2026-08-12',
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 1000,
        'paid' => 1000,
        'product_returned' => 80,
        'due' => 0,
        'purchase_cost' => 600,
        'profit' => 320,
        'is_paid' => true,
    ]);

    $totals = YearlyReportChart::monthlyTotals(2026);

    expect($totals['sold'][7])->toBe(920.0);
});
