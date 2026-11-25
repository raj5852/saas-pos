<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(int $tenantId): void
    {
        $suppliers = [
            [
                'name' => 'Default Supplier',
                'email' => null,
                'address' => null,
                'opening_receivable' => 0,
                'opening_payable' => 0,
                'is_default' => true,
                'note' => 'System default supplier for quick purchases',
            ],
            [
                'name' => 'ABC Distributors',
                'email' => 'abc@example.com',
                'address' => 'Motijheel, Dhaka',
                'opening_receivable' => 0,
                'opening_payable' => 2500,
                'is_default' => false,
                'note' => 'Primary wholesaler',
            ],
            [
                'name' => 'Fresh Farm Supply',
                'email' => 'fresh@example.com',
                'address' => 'Gazipur, Bangladesh',
                'opening_receivable' => 300,
                'opening_payable' => 0,
                'is_default' => false,
                'note' => null,
            ],
            [
                'name' => 'Metro Trading',
                'email' => null,
                'address' => 'Sylhet, Bangladesh',
                'opening_receivable' => 0,
                'opening_payable' => 1200,
                'is_default' => false,
                'note' => 'Monthly settlement',
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::query()->create([
                ...$supplier,
                'tenant_id' => $tenantId,
            ]);
        }
    }
}
