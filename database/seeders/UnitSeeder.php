<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(int $tenantId): void
    {
        $pieces = Unit::query()->create([
            'unit_name' => 'Pices',
            'is_default' => true,
            'tenant_id' => $tenantId,
        ]);

        Unit::query()->create([
            'unit_name' => 'Dozon',
            'related_to_unit' => $pieces->id,
            'operator' => '*',
            'related_by_value' => 12,
            'tenant_id' => $tenantId,
        ]);

        $baseUnits = ['kg', 'gm', 'Litre', 'Box', 'Packet'];

        foreach ($baseUnits as $unitName) {
            Unit::query()->create([
                'unit_name' => $unitName,
                'tenant_id' => $tenantId,
            ]);
        }
    }
}
