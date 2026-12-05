<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

class ExpenseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(int $tenantId): void
    {
        $user = User::query()->where('tenant_id', $tenantId)->first();

        if ($user === null) {
            return;
        }

        Auth::login($user);

        $account = Account::query()
            ->where('tenant_id', $tenantId)
            ->where('name', 'City Bank')
            ->where('is_enabled', true)
            ->first()
            ?? Account::query()
                ->where('tenant_id', $tenantId)
                ->where('is_enabled', true)
                ->orderByDesc('current_balance')
                ->first();

        $categories = ExpenseCategory::query()
            ->where('tenant_id', $tenantId)
            ->pluck('id', 'name');

        if ($account === null || $categories->isEmpty()) {
            return;
        }

        $entries = [
            ['name' => 'Shop rent', 'amount' => 12000, 'category' => 'Rent', 'days_ago' => 3],
            ['name' => 'Electricity bill', 'amount' => 2800, 'category' => 'Utilities', 'days_ago' => 5],
            ['name' => 'Staff salary', 'amount' => 15000, 'category' => 'Salary', 'days_ago' => 7],
            ['name' => 'Delivery van fuel', 'amount' => 3500, 'category' => 'Transport', 'days_ago' => 9],
            ['name' => 'Internet', 'amount' => 1200, 'category' => 'Utilities', 'days_ago' => 12],
            ['name' => 'Cleaning supplies', 'amount' => 650, 'category' => 'Miscellaneous', 'days_ago' => 14],
            ['name' => 'Shop rent', 'amount' => 12000, 'category' => 'Rent', 'days_ago' => 33],
            ['name' => 'Electricity bill', 'amount' => 2650, 'category' => 'Utilities', 'days_ago' => 20],
            ['name' => 'Staff salary', 'amount' => 15000, 'category' => 'Salary', 'days_ago' => 37],
            ['name' => 'Courier charges', 'amount' => 900, 'category' => 'Transport', 'days_ago' => 18],
            ['name' => 'POS paper rolls', 'amount' => 450, 'category' => 'Miscellaneous', 'days_ago' => 25],
            ['name' => 'Water bill', 'amount' => 400, 'category' => 'Utilities', 'days_ago' => 28],
        ];

        foreach ($entries as $entry) {
            $categoryId = $categories[$entry['category']] ?? null;

            if ($categoryId === null) {
                continue;
            }

            Expense::record([
                'expense_name' => $entry['name'],
                'expense_amount' => $entry['amount'],
                'expense_date' => now()->subDays($entry['days_ago'])->toDateString(),
                'expense_category_id' => $categoryId,
                'account_id' => $account->id,
                'expense_note' => null,
            ]);
        }
    }
}
