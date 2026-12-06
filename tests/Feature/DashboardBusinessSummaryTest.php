<?php

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\BusinessSummaryWidget;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the dashboard shows business summary totals for the logged-in shop', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $supplier = Supplier::query()->create(['name' => 'Rahim Traders']);
    $category = ExpenseCategory::query()->create(['name' => 'Utilities']);
    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 1000,
        'current_balance' => 1000,
    ]);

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
        'profit' => 80,
        'is_paid' => false,
    ]);

    Order::query()->create([
        'date' => '2026-11-28',
        'customer_id' => $customer->id,
        'invoice_no' => 8,
        'discount_amount' => 0,
        'receivable' => 40,
        'paid' => 40,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 25,
        'profit' => 15,
        'is_paid' => true,
    ]);

    Purchase::query()->create([
        'date' => '2026-11-27',
        'supplier_id' => $supplier->id,
        'bill_no' => 4,
        'payable' => 128,
        'paid' => 40,
        'due' => 88,
        'is_opening' => false,
    ]);

    Expense::query()->create([
        'expense_name' => 'Electric bill',
        'expense_amount' => 25,
        'expense_date' => '2026-11-26',
        'expense_category_id' => $category->id,
        'account_id' => $account->id,
    ]);

    $setting = Setting::current();
    $setting->sms_count = 42;
    $setting->save();

    expect(BusinessSummaryWidget::metrics())->toBe([
        'net_sale' => 215.0,
        'sale_due' => 30.0,
        'sale_return' => 5.0,
        'expense' => 25.0,
        'net_purchase' => 128.0,
        'purchase_due' => 88.0,
        'profit' => 70.0,
        'sms_available' => 42,
    ]);

    config(['app.env' => 'local']);

    $this->get(Dashboard::getUrl())
        ->assertSuccessful()
        ->assertSee('Net Sale')
        ->assertSee('215.00')
        ->assertSee('Purchase Due')
        ->assertSee('88.00')
        ->assertSee('70.00')
        ->assertSee('Total SMS Available')
        ->assertSee('42');
});

test('business summary metrics ignore other tenants', function () {
    $tenantA = Tenant::query()->create(['name' => 'Shop A']);
    $tenantB = Tenant::query()->create(['name' => 'Shop B']);
    $userA = User::factory()->create(['tenant_id' => $tenantA->id]);
    $userB = User::factory()->create(['tenant_id' => $tenantB->id]);

    $customerA = Customer::query()->create(['name' => 'Customer A', 'tenant_id' => $tenantA->id]);
    $customerB = Customer::query()->create(['name' => 'Customer B', 'tenant_id' => $tenantB->id]);

    $this->actingAs($userA);

    Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customerA->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 100,
        'paid' => 100,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 60,
        'profit' => 40,
        'is_paid' => true,
    ]);

    $this->actingAs($userB);

    Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customerB->id,
        'invoice_no' => 1,
        'discount_amount' => 0,
        'receivable' => 900,
        'paid' => 900,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 500,
        'profit' => 400,
        'is_paid' => true,
    ]);

    $this->actingAs($userA);

    expect(BusinessSummaryWidget::metrics()['net_sale'])->toBe(100.0);

    $this->actingAs($userB);

    expect(BusinessSummaryWidget::metrics()['net_sale'])->toBe(900.0);
});
