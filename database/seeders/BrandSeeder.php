<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(int $tenantId): void
    {
        $brands = [
            ['name' => 'Nestle', 'descriptin' => 'Food and beverages'],
            ['name' => 'Unilever', 'descriptin' => 'Consumer goods'],
            ['name' => 'Pran', 'descriptin' => 'Local FMCG brand'],
            ['name' => 'Aarong', 'descriptin' => 'Lifestyle and food products'],
        ];

        foreach ($brands as $brand) {
            Brand::query()->create([
                ...$brand,
                'tenant_id' => $tenantId,
            ]);
        }
    }
}
