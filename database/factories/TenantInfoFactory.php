<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\TenantInfo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantInfo>
 */
class TenantInfoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tenant = Tenant::query()->create([
            'name' => fake()->company(),
        ]);

        return [
            'tenant_id' => $tenant->id,
            'whatsapp_number' => '8801316288272',
            'note' => fake()->sentence(),
        ];
    }
}
