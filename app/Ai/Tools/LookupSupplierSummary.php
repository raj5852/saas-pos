<?php

namespace App\Ai\Tools;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupSupplierSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live supplier summary figures for the logged-in shop. Leave query empty for supplier count and total due. Pass a supplier name or phone for that supplier payable, paid, purchase due, wallet, and total due. Does not create, edit, delete, or take a wallet payment, and does not return the full supplier list or ledger.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Supplier figures cannot be read.';
        }

        if (! $user->can('viewAny', Supplier::class)) {
            return 'This user cannot open Suppliers. Do not share supplier figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);

        $matchQuery = Supplier::query()
            ->excludingDefault()
            ->when($safeQuery !== '', function ($builder) use ($safeQuery): void {
                $builder->where(function ($inner) use ($safeQuery): void {
                    $inner->where('name', 'like', '%'.$safeQuery.'%')
                        ->orWhere('phone', 'like', '%'.$safeQuery.'%');
                });
            });

        $listedTotalDue = Supplier::sumListedTotalDue(
            DB::query()->fromSub(
                Supplier::query()
                    ->excludingDefault()
                    ->withSum('purchases as purchase_due', 'due')
                    ->toBase(),
                'listed_suppliers',
            ),
        );

        $supplierCount = Supplier::query()->excludingDefault()->count();

        if ($safeQuery === '') {
            if ($supplierCount === 0) {
                return 'This shop has no suppliers.';
            }

            return implode("\n", [
                'Supplier summary:',
                'Supplier count: '.$supplierCount,
                'Total due: '.money($listedTotalDue),
                'The default supplier is left out, same as the Suppliers list. The full supplier list is on Suppliers. Ledger rows are on Supplier ledger. This tool does not create, edit, delete, or take a wallet payment.',
            ]);
        }

        $matchedCount = (clone $matchQuery)->count();

        $suppliers = (clone $matchQuery)
            ->withSum('purchases as purchase_payable', 'payable')
            ->withSum('purchases as purchase_paid', 'paid')
            ->withSum('purchases as purchase_due', 'due')
            ->orderBy('name')
            ->limit(10)
            ->get();

        if ($suppliers->isEmpty()) {
            return 'No supplier matched "'.$query.'".';
        }

        $lines = [
            'Supplier summary:',
            'Supplier count: '.$supplierCount,
            'Total due: '.money($listedTotalDue),
            'Matched suppliers: '.$matchedCount,
            'Showing: '.$suppliers->count(),
        ];

        foreach ($suppliers as $supplier) {
            $phone = filled($supplier->phone) ? $supplier->phone : '—';

            $lines[] = '- '.$supplier->name
                .'; phone '.$phone
                .'; payable '.money($supplier->purchasePayable())
                .'; paid '.money($supplier->purchasePaid())
                .'; purchase due '.money($supplier->purchaseDue())
                .'; wallet '.$supplier->openingWalletLabel()
                .'; total due '.money($supplier->totalDue());
        }

        if ($matchedCount > $suppliers->count()) {
            $lines[] = 'More suppliers matched. Ask with a more specific name or phone, or open Suppliers.';
        }

        $lines[] = 'The default supplier is left out, same as the Suppliers list. The full supplier list is on Suppliers. Ledger rows are on Supplier ledger. This tool does not create, edit, delete, or take a wallet payment.';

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
