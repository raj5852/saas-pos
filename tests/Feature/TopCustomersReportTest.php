<?php

use App\Filament\Pages\TopCustomersReport;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('top customers report ranks customers by receivable in the selected date range', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-15 12:00:00'));

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    Customer::query()->create([
        'name' => 'Walk-in Customer',
        'is_default' => true,
    ]);

    $karim = Customer::query()->create([
        'name' => 'Karim Mia',
        'email' => 'karim@example.com',
        'phone' => '01711111111',
        'address' => 'Dhaka',
    ]);

    $rahim = Customer::query()->create([
        'name' => 'Rahim Ahmed',
        'email' => 'rahim@example.com',
    ]);

    Order::query()->create([
        'date' => '2026-12-10',
        'customer_id' => $karim->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 1500,
        'paid' => 1500,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 900,
        'profit' => 600,
        'is_paid' => true,
    ]);

    Order::query()->create([
        'date' => '2026-12-12',
        'customer_id' => $rahim->id,
        'invoice_no' => 2,
        'discount_amount' => 0,
        'receivable' => 800,
        'paid' => 800,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 500,
        'profit' => 300,
        'is_paid' => true,
    ]);

    Order::query()->create([
        'date' => '2026-11-30',
        'customer_id' => $rahim->id,
        'invoice_no' => 3,
        'discount_amount' => 0,
        'receivable' => 5000,
        'paid' => 5000,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 3000,
        'profit' => 2000,
        'is_paid' => true,
    ]);

    $start = Carbon::parse('2026-12-01');
    $end = Carbon::parse('2026-12-31');

    $listed = TopCustomersReport::topCustomersQuery($start, $end)->get();

    expect($listed)->toHaveCount(2)
        ->and($listed->first()->name)->toBe('Karim Mia')
        ->and((float) $listed->first()->total_sell)->toBe(1500.0)
        ->and((float) $listed->last()->total_sell)->toBe(800.0);

    config(['app.env' => 'local']);

    $this->get(TopCustomersReport::getUrl())
        ->assertSuccessful()
        ->assertSee('Top Customers')
        ->assertSee('Total sell')
        ->assertSee('Start date')
        ->assertSee('End date')
        ->assertSee('Karim Mia')
        ->assertSee('karim@example.com')
        ->assertSee('Rahim Ahmed')
        ->assertDontSee('Walk-in Customer');
});

test('top customers report defaults to the current calendar month', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-15 12:00:00'));

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $period = (new TopCustomersReport)->resolvedPeriod();

    expect($period)->not->toBeNull()
        ->and($period[0]->toDateString())->toBe('2026-12-01')
        ->and($period[1]->toDateString())->toBe('2026-12-31');
});
