<?php

namespace Database\Seeders;

use App\Models\Owner;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OwnerSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(int $tenantId): void
    {
        $owners = [
            [
                'name' => 'Store Owner',
                'mobile' => '01710000001',
                'address' => 'Dhaka, Bangladesh',
                'invested' => 0,
                'withdrawn' => 0,
            ],
            [
                'name' => 'Business Partner',
                'mobile' => '01710000002',
                'address' => 'Chittagong, Bangladesh',
                'invested' => 0,
                'withdrawn' => 0,
            ],
        ];

        foreach ($owners as $owner) {
            Owner::query()->create([
                ...$owner,
                'tenant_id' => $tenantId,
            ]);
        }
    }
}
