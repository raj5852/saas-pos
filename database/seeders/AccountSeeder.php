<?php

namespace Database\Seeders;

use App\Enums\TransitionType;
use App\Models\Account;
use App\Models\Transition;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AccountSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(int $tenantId): void
    {
        $accounts = [
            [
                'name' => 'Cash Counter',
                'opening_balance' => 25000,
            ],
            [
                'name' => 'City Bank',
                'opening_balance' => 150000,
            ],
            [
                'name' => 'bKash Merchant',
                'opening_balance' => 5000,
            ],
        ];

        foreach ($accounts as $accountData) {
            $openingBalance = (float) $accountData['opening_balance'];

            $account = Account::query()->create([
                'name' => $accountData['name'],
                'opening_balance' => $openingBalance,
                'current_balance' => $openingBalance,
                'uuid' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
            ]);

            if ($openingBalance <= 0) {
                continue;
            }

            Transition::query()->create([
                'account_id' => $account->id,
                'tenant_id' => $tenantId,
                'date' => now()->toDateString(),
                'amount' => $openingBalance,
                'type' => TransitionType::OpeningBalance,
                'note' => null,
            ]);
        }
    }
}
