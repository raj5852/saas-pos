<?php

namespace App\Ai\Tools;

use App\Filament\Pages\Returns;
use App\Models\ReturnList;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupReturnSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live return summary figures for the logged-in shop. Leave invoice_no empty for returned today, today return count, total returned, and return count. Pass invoice_no for returns on that sale bill. Does not save or delete a return, and does not return the full returns list.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Return figures cannot be read.';
        }

        if (! $user->can('View:Returns')) {
            return 'This user cannot open Returns. Do not share return figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'invoice_no' => ['nullable', 'integer', 'min:1'],
        ]);

        $invoiceNo = $validated['invoice_no'] ?? null;

        if ($invoiceNo !== null) {
            return $this->invoiceSummary((int) $invoiceNo);
        }

        $summary = Returns::summaryFigures();

        return implode("\n", [
            'Returns summary:',
            'Returned Today: '.money($summary['returned_today']),
            'Return count today: '.$summary['return_count_today'],
            'Total Returned: '.money($summary['total_returned']),
            'Return count: '.$summary['return_count'],
            'Today uses the sale invoice date, same as the Returns list. The full return list is on Returns. This tool does not save or delete a return.',
        ]);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'invoice_no' => $schema->integer(),
        ];
    }

    private function invoiceSummary(int $invoiceNo): string
    {
        $matchQuery = ReturnList::query()
            ->whereHas('order', fn ($query) => $query->where('invoice_no', $invoiceNo));

        $matchedCount = (clone $matchQuery)->count();

        $returns = (clone $matchQuery)
            ->with(['order', 'customer'])
            ->orderBy('id')
            ->limit(10)
            ->get();

        if ($returns->isEmpty()) {
            return 'No return matched invoice '.$invoiceNo.'.';
        }

        $lines = [
            'Returns for invoice '.$invoiceNo.':',
            'Matched returns: '.$matchedCount,
            'Showing: '.$returns->count(),
        ];

        foreach ($returns as $return) {
            $customer = $return->customer?->name ?? '—';
            $saleDate = $return->sale_date ? date('Y-m-d', strtotime((string) $return->sale_date)) : '—';

            $lines[] = '- sale date '.$saleDate
                .'; customer '.$customer
                .'; total '.money((float) $return->total)
                .'; cash refunded '.money((float) $return->cash_refunded)
                .'; wallet '.money((float) $return->wallet_amount);
        }

        $lines[] = 'Matched return total: '.money((float) (clone $matchQuery)->sum('total'));

        if ($matchedCount > $returns->count()) {
            $lines[] = 'More returns matched. Open Returns for the full list.';
        }

        $lines[] = 'This tool does not save or delete a return.';

        return implode("\n", $lines);
    }
}
