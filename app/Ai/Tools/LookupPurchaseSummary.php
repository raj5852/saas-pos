<?php

namespace App\Ai\Tools;

use App\Filament\Pages\ManagePurchases;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupPurchaseSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live purchase summary figures for the logged-in shop. Leave bill_no empty for today payable, paid, due, and shop totals. Pass bill_no for one purchase bill. Does not create, edit, pay, or delete a purchase, and does not return the full purchase list.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Purchase figures cannot be read.';
        }

        if (! $user->can('View:ManagePurchases')) {
            return 'This user cannot open Manage Purchases. Do not share purchase figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'bill_no' => ['nullable', 'integer', 'min:1'],
        ]);

        $billNo = $validated['bill_no'] ?? null;

        if ($billNo !== null) {
            return $this->billSummary((int) $billNo);
        }

        $summary = ManagePurchases::summaryFigures();

        return implode("\n", [
            'Purchase summary:',
            'Payable Today: '.money($summary['payable_today']),
            'Paid Today: '.money($summary['paid_today']),
            'Due Today: '.money($summary['due_today']),
            'Purchase count today: '.$summary['purchase_count_today'],
            'Total Payable: '.money($summary['total_payable']),
            'Total Paid: '.money($summary['total_paid']),
            'Total Due: '.money($summary['total_due']),
            'Purchase count: '.$summary['purchase_count'],
            'The full bill list is on Manage Purchases. This tool does not create, edit, pay, or delete a purchase.',
        ]);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'bill_no' => $schema->integer(),
        ];
    }

    private function billSummary(int $billNo): string
    {
        $purchase = Purchase::query()
            ->with('supplier')
            ->where('bill_no', $billNo)
            ->first();

        if ($purchase === null) {
            return 'No purchase matched bill '.$billNo.'.';
        }

        $supplier = $purchase->supplier?->name ?? '—';

        return implode("\n", [
            'Purchase bill '.$purchase->bill_no.':',
            'Date: '.($purchase->date ? date('Y-m-d', strtotime((string) $purchase->date)) : '—'),
            'Supplier: '.$supplier,
            'Payable: '.money((float) $purchase->payable),
            'Paid: '.money((float) $purchase->paid),
            'Due: '.money((float) $purchase->due),
            'This tool does not create, edit, pay, or delete a purchase.',
        ]);
    }
}
