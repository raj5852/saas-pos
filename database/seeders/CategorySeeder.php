<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(int $tenantId): void
    {
        $categories = [
            'Grocery',
            'Beverages',
            'Snacks',
            'Personal Care',
            'Household',
        ];

        foreach ($categories as $name) {
            $category = new Category([
                'name' => $name,
            ]);
            $category->tenant_id = $tenantId;
            $category->save();
        }
    }
}
