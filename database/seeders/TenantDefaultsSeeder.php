<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use RuntimeException;

class TenantDefaultsSeeder extends Seeder
{
    public function run(int $tenantId): void
    {
        $customer = new Customer([
            'name' => 'Walk-in customer',
            'email' => null,
            'address' => null,
            'wallet_balance' => 0,
            'is_default' => true,
            'note' => 'System default customer for walk-in and quick sales',
        ]);
        $customer->tenant_id = $tenantId;

        if (! $customer->save()) {
            throw new RuntimeException('Failed to save the default walk-in customer.');
        }

        $customer->recordOpeningLedger();

        $supplier = new Supplier([
            'name' => 'Default Supplier',
            'email' => null,
            'address' => null,
            'wallet_balance' => 0,
            'is_default' => true,
            'note' => 'System default supplier for quick purchases',
        ]);
        $supplier->tenant_id = $tenantId;

        if (! $supplier->save()) {
            throw new RuntimeException('Failed to save the default supplier.');
        }

        $supplier->recordOpeningLedger();

        $account = new Account([
            'name' => 'Cash Counter',
            'opening_balance' => 0,
        ]);
        $account->tenant_id = $tenantId;

        if (! $account->save()) {
            throw new RuntimeException('Failed to save the default cash account.');
        }

        $unit = new Unit([
            'unit_name' => 'Pices',
            'is_default' => true,
        ]);
        $unit->tenant_id = $tenantId;

        if (! $unit->save()) {
            throw new RuntimeException('Failed to save the default unit.');
        }
    }
}
