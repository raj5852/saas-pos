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
                'wallet_balance' => 0,
                'is_default' => true,
                'note' => 'System default supplier for quick purchases',
            ],
            [
                'name' => 'ABC Distributors',
                'email' => 'abc@example.com',
                'address' => 'Motijheel, Dhaka',
                'wallet_balance' => -2500,
                'is_default' => false,
                'note' => 'Primary wholesaler',
            ],
            [
                'name' => 'Fresh Farm Supply',
                'email' => 'fresh@example.com',
                'address' => 'Gazipur, Bangladesh',
                'wallet_balance' => 300,
                'is_default' => false,
                'note' => null,
            ],
            [
                'name' => 'Metro Trading',
                'email' => null,
                'address' => 'Sylhet, Bangladesh',
                'wallet_balance' => -1200,
                'is_default' => false,
                'note' => 'Monthly settlement',
            ],
        ];

        foreach ($suppliers as $supplier) {
            $record = new Supplier($supplier);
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
