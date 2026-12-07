<?php

namespace Database\Factories;

use App\Enums\LoginHistoryStatus;
use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LoginHistory>
 */
class LoginHistoryFactory extends Factory
{
    protected $model = LoginHistory::class;

    public function configure(): static
    {
        return $this->afterMaking(function (LoginHistory $history): void {
            if ($history->tenant_id !== null) {
                return;
            }

            $tenantId = User::query()->whereKey($history->user_id)->value('tenant_id');

            if ($tenantId !== null) {
                $history->tenant_id = $tenantId;
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'browser' => fake()->randomElement(['Chrome', 'Firefox', 'Safari', 'Edge']),
            'device' => fake()->randomElement(['Desktop', 'Mobile', 'Tablet']),
            'status' => fake()->randomElement(LoginHistoryStatus::cases()),
        ];
    }

    public function login(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => LoginHistoryStatus::Login,
        ]);
    }

    public function logout(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => LoginHistoryStatus::Logout,
        ]);
    }
}
