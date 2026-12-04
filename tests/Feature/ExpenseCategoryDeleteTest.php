<?php

use App\Models\Account;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an expense category used on an expense cannot be deleted', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $category = ExpenseCategory::query()->create(['name' => 'Rent', 'tenant_id' => $tenant->id]);
    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 1000,
        'current_balance' => 1000,
        'tenant_id' => $tenant->id,
    ]);

    Expense::query()->create([
        'expense_name' => 'Shop rent',
        'expense_amount' => 100,
        'expense_date' => now()->toDateString(),
        'expense_category_id' => $category->id,
        'account_id' => $account->id,
        'tenant_id' => $tenant->id,
    ]);

    expect($category->deleteRefusal())->toBe('Cannot delete: this expense category is used on an expense.')
        ->and(ExpenseCategory::query()->whereKey($category->id)->exists())->toBeTrue();
});

test('an expense category with no expenses can be deleted', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $category = ExpenseCategory::query()->create(['name' => 'Unused', 'tenant_id' => $tenant->id]);

    expect($category->deleteRefusal())->toBeNull();

    $category->delete();

    expect(ExpenseCategory::query()->whereKey($category->id)->exists())->toBeFalse();
});
