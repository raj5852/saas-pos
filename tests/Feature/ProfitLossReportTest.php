<?php

use App\Filament\Pages\ProfitLossReport;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('profit and loss report totals sales cost expenses and profit by month', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $category = ExpenseCategory::query()->create(['name' => 'Utilities']);
    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 0,
        'current_balance' => 0,
    ]);

    Order::query()->create([
        'date' => '2026-08-12',
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 1000,
        'paid' => 1000,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 600,
        'profit' => 400,
        'is_paid' => true,
    ]);

    Expense::query()->create([
        'expense_name' => 'Rent',
        'expense_amount' => 50,
        'expense_date' => '2026-08-20',
        'expense_category_id' => $category->id,
        'account_id' => $account->id,
    ]);

    $rows = ProfitLossReport::monthlyRows(
        Carbon::parse('2026-08-01'),
        Carbon::parse('2026-08-01'),
    );

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['month'])->toBe('August 2026')
        ->and($rows[0]['sales'])->toBe(1000.0)
        ->and($rows[0]['cost_of_goods_sold'])->toBe(600.0)
        ->and($rows[0]['gross_profit'])->toBe(400.0)
        ->and($rows[0]['expenses'])->toBe(50.0)
        ->and($rows[0]['net_profit'])->toBe(350.0);

    config(['app.env' => 'local']);

    $this->get(ProfitLossReport::getUrl())
        ->assertSuccessful()
        ->assertSee('Profit & Loss Report')
        ->assertDontSee(__('Export PDF'), false)
        ->assertSee('August 2026');
});

test('profit and loss report rejects a month range wider than five years', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $page = new ProfitLossReport;
    $page->tableFilters = [
        'period' => [
            'start_month' => '2020-01-01',
            'end_month' => '2026-02-01',
        ],
    ];

    expect($page->resolvedPeriod())->toBeNull();
});

test('profit and loss report uses net sales and order profit after a return', function () {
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

    $rows = ProfitLossReport::monthlyRows(
        Carbon::parse('2026-08-01'),
        Carbon::parse('2026-08-01'),
    );

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['sales'])->toBe(920.0)
        ->and($rows[0]['cost_of_goods_sold'])->toBe(600.0)
        ->and($rows[0]['gross_profit'])->toBe(320.0);
});

test('profit and loss report includes a sale and expense on the last day of the month', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $category = ExpenseCategory::query()->create(['name' => 'Utilities']);
    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 0,
        'current_balance' => 0,
    ]);

    Order::query()->create([
        'date' => '2026-08-31',
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 100,
        'paid' => 100,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 40,
        'profit' => 60,
        'is_paid' => true,
    ]);

    Expense::query()->create([
        'expense_name' => 'Rent',
        'expense_amount' => 10,
        'expense_date' => '2026-08-31',
        'expense_category_id' => $category->id,
        'account_id' => $account->id,
    ]);

    $rows = ProfitLossReport::monthlyRows(
        Carbon::parse('2026-08-01'),
        Carbon::parse('2026-08-01'),
    );

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['sales'])->toBe(100.0)
        ->and($rows[0]['expenses'])->toBe(10.0)
        ->and($rows[0]['net_profit'])->toBe(50.0);
});
