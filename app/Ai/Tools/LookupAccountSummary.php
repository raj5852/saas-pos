<?php

namespace App\Ai\Tools;

use App\Models\Account;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupAccountSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live account balances for the logged-in shop. Pass an account name to search one account, or leave name empty for every account, current balances, enabled status, and the total. Does not add, withdraw, or transfer money, and does not return full history.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Account balances cannot be read.';
        }

        if (! $user->can('viewAny', Account::class)) {
            return 'This user cannot open Accounts. Do not share account balances. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $name = trim((string) ($validated['name'] ?? ''));
        $safeName = str_replace(['%', '_'], '', $name);

        $matchQuery = Account::query()
            ->when($safeName !== '', function ($query) use ($safeName): void {
                $query->where('name', 'like', '%'.$safeName.'%');
            });

        $matchedCount = (clone $matchQuery)->count();

        $accounts = (clone $matchQuery)
            ->orderBy('name')
            ->limit(20)
            ->get(['name', 'opening_balance', 'current_balance', 'is_enabled']);

        if ($accounts->isEmpty()) {
            if ($safeName === '') {
                return 'This shop has no accounts.';
            }

            $availableCount = Account::query()->count();
            $available = Account::query()
                ->orderBy('name')
                ->limit(20)
                ->pluck('name')
                ->all();

            $message = 'No account matched "'.$name.'". Available accounts: '.($available === [] ? 'none' : implode(', ', $available)).'.';

            if ($availableCount > count($available)) {
                $message .= ' More accounts exist. Ask with a more specific name, or open Accounts.';
            }

            return $message;
        }

        $lines = [
            'Account summary:',
            'Matched accounts: '.$matchedCount,
            'Showing: '.$accounts->count(),
        ];

        foreach ($accounts as $account) {
            $current = (float) $account->current_balance;
            $lines[] = '- '.$account->name
                .'; opening '.signedMoney((float) $account->opening_balance)
                .'; current '.signedMoney($current)
                .'; '.($account->is_enabled ? 'enabled' : 'disabled');
        }

        $lines[] = 'Matched total current balance: '.signedMoney((float) (clone $matchQuery)->sum('current_balance'));

        if ($matchedCount > $accounts->count()) {
            $lines[] = 'More accounts matched. Ask with a more specific name, or open Accounts.';
        }

        if ($safeName === '') {
            $shopTotal = (float) Account::query()->sum('current_balance');
            $lines[] = 'Shop total current balance: '.signedMoney($shopTotal);
            $lines[] = 'Account count: '.Account::query()->count();
        }

        $lines[] = 'Full movement history is on the account History page. This tool does not add, withdraw, or transfer money.';

        return implode("\n", $lines);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string(),
        ];
    }
}
