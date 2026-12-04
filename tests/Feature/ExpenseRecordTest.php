<?php

use App\Enums\TransitionType;
use App\Models\Account;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;

uses(RefreshDatabase::class);

test('recording an expense spends the account and writes history', function () {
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

    $expense = Expense::record([
        'expense_name' => 'Shop rent',
        'expense_amount' => 250,
        'expense_date' => '2026-11-29',
        'expense_category_id' => $category->id,
        'account_id' => $account->id,
        'expense_note' => 'November',
    ]);

    $account->refresh();
    $transition = Transition::query()
        ->where('type', TransitionType::Spent)
        ->first();

    expect((float) $account->current_balance)->toBe(750.0)
        ->and($transition?->account_id)->toBe($account->id)
        ->and((float) $transition?->amount)->toBe(250.0)
        ->and($transition?->transitionable?->is($expense))->toBeTrue()
        ->and($transition?->note)->toBe('Expense: Shop rent — November')
        ->and($transition?->date?->toDateString())->toBe('2026-11-29');
});

test('recording an expense is refused when the account balance is too low', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $category = ExpenseCategory::query()->create(['name' => 'Rent', 'tenant_id' => $tenant->id]);
    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 100,
        'current_balance' => 100,
        'tenant_id' => $tenant->id,
    ]);

    expect(fn () => Expense::record([
        'expense_name' => 'Shop rent',
        'expense_amount' => 250,
        'expense_date' => '2026-11-29',
        'expense_category_id' => $category->id,
        'account_id' => $account->id,
        'expense_note' => null,
    ]))->toThrow(InvalidArgumentException::class, 'Insufficient balance');

    expect(Expense::query()->count())->toBe(0)
        ->and(Transition::query()->where('type', TransitionType::Spent)->count())->toBe(0)
        ->and((float) $account->fresh()->current_balance)->toBe(100.0);
});

test('voiding an expense restores the account balance', function () {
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

    $expense = Expense::record([
        'expense_name' => 'Tea',
        'expense_amount' => 40,
        'expense_date' => '2026-11-29',
        'expense_category_id' => $category->id,
        'account_id' => $account->id,
        'expense_note' => null,
    ]);

    $expense->void();

    expect(Expense::query()->count())->toBe(0)
        ->and(Transition::query()->where('type', TransitionType::Spent)->count())->toBe(0)
        ->and((float) $account->fresh()->current_balance)->toBe(1000.0);
});
