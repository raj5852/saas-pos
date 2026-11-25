<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(int $tenantId): void
    {
        $customers = [
            [
                'name' => 'Default Customer',
                'email' => null,
                'address' => null,
                'opening_receivable' => 0,
                'opening_payable' => 0,
                'is_default' => true,
                'note' => 'System default customer for walk-in and quick sales',
            ],
            [
                'name' => 'Rahim Store',
                'email' => 'rahim@example.com',
                'address' => 'Dhaka, Bangladesh',
                'opening_receivable' => 1500,
                'opening_payable' => 0,
                'is_default' => false,
                'note' => 'Regular retail customer',
            ],
            [
                'name' => 'Karim Traders',
                'email' => 'karim@example.com',
                'address' => 'Chittagong, Bangladesh',
                'opening_receivable' => 0,
                'opening_payable' => 500,
                'is_default' => false,
                'note' => null,
            ],
        ];

        foreach ($customers as $customer) {
            Customer::query()->create([
                ...$customer,
                'tenant_id' => $tenantId,
            ]);
        }
    }
}
