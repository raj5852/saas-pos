<?php

namespace App\Ai\Tools;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupCustomerSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live customer summary figures for the logged-in shop. Leave query empty for customer count and total due. Pass a customer name or phone for that customer receivable, paid, sale due, wallet, and total due. Does not create, edit, delete, or take a wallet payment, and does not return the full customer list or ledger.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Customer figures cannot be read.';
        }

        if (! $user->can('viewAny', Customer::class)) {
            return 'This user cannot open Customers. Do not share customer figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);

        $matchQuery = Customer::query()
            ->excludingDefault()
            ->when($safeQuery !== '', function ($builder) use ($safeQuery): void {
                $builder->where(function ($inner) use ($safeQuery): void {
                    $inner->where('name', 'like', '%'.$safeQuery.'%')
                        ->orWhere('phone', 'like', '%'.$safeQuery.'%');
                });
            });

        $listedTotalDue = Customer::sumListedTotalDue(
            DB::query()->fromSub(
                Customer::query()
                    ->excludingDefault()
                    ->withSum('orders as sale_due', 'due')
                    ->toBase(),
                'listed_customers',
            ),
        );

        $customerCount = Customer::query()->excludingDefault()->count();

        if ($safeQuery === '') {
            if ($customerCount === 0) {
                return 'This shop has no customers.';
            }

            return implode("\n", [
                'Customer summary:',
                'Customer count: '.$customerCount,
                'Total due: '.money($listedTotalDue),
                'The walk-in customer is left out, same as the Customers list. The full customer list is on Customers. Ledger rows are on Customer ledger. This tool does not create, edit, delete, or take a wallet payment.',
            ]);
        }

        $matchedCount = (clone $matchQuery)->count();

        $customers = (clone $matchQuery)
            ->withSum('orders as sale_receivable', 'receivable')
            ->withSum('orders as sale_paid', 'paid')
            ->withSum('orders as sale_due', 'due')
            ->orderBy('name')
            ->limit(10)
            ->get();

        if ($customers->isEmpty()) {
            return 'No customer matched "'.$query.'".';
        }

        $lines = [
            'Customer summary:',
            'Customer count: '.$customerCount,
            'Total due: '.money($listedTotalDue),
            'Matched customers: '.$matchedCount,
            'Showing: '.$customers->count(),
        ];

        foreach ($customers as $customer) {
            $phone = filled($customer->phone) ? $customer->phone : '—';

            $lines[] = '- '.$customer->name
                .'; phone '.$phone
                .'; receivable '.money($customer->saleReceivable())
                .'; paid '.money($customer->salePaid())
                .'; sale due '.money($customer->saleDue())
                .'; wallet '.$customer->openingWalletLabel()
                .'; total due '.money($customer->totalDue());
        }

        if ($matchedCount > $customers->count()) {
            $lines[] = 'More customers matched. Ask with a more specific name or phone, or open Customers.';
        }

        $lines[] = 'The walk-in customer is left out, same as the Customers list. The full customer list is on Customers. Ledger rows are on Customer ledger. This tool does not create, edit, delete, or take a wallet payment.';

        return implode("\n", $lines);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string(),
        ];
    }
}
