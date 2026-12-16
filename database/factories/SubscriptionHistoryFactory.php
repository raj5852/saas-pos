<?php

namespace Database\Factories;

use App\Models\SubscriptionHistory;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionHistory>
 */
class SubscriptionHistoryFactory extends Factory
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
            'months' => 1,
            'monthly_cost' => 200,
            'total' => 200,
            'previous_end_date' => null,
            'end_date' => now()->addMonth()->toDateString(),
        ];
    }
}
