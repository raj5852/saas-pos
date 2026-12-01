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
                'name' => 'Walk-in customer',
                'email' => null,
                'address' => null,
                'wallet_balance' => 0,
                'is_default' => true,
                'note' => 'System default customer for walk-in and quick sales',
            ],
            [
                'name' => 'Rahim Store',
                'email' => 'rahim@example.com',
                'address' => 'Dhaka, Bangladesh',
                'wallet_balance' => 1500,
                'is_default' => false,
                'note' => 'Regular retail customer',
            ],
            [
                'name' => 'Karim Traders',
                'email' => 'karim@example.com',
                'address' => 'Chittagong, Bangladesh',
                'wallet_balance' => -500,
                'is_default' => false,
                'note' => null,
            ],
        ];

        foreach ($customers as $customer) {
            $record = new Customer($customer);
            $record->tenant_id = $tenantId;
            $record->uuid = get_uuid();
            $record->save();
            $record->recordOpeningLedger();

            $ledger = $record->ledgers()->latest('id')->first();

            if ($ledger !== null) {
                $ledger->tenant_id = $tenantId;
                $ledger->save();
            }
        }
    }
}
