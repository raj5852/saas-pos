<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(int $tenantId): void
    {
        foreach (['Rent', 'Utilities', 'Salary', 'Transport', 'Miscellaneous'] as $name) {
            ExpenseCategory::query()->create([
                'name' => $name,
                'tenant_id' => $tenantId,
            ]);
        }
    }
}
