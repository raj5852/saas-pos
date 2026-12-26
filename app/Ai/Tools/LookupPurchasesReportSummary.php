<?php

namespace App\Ai\Tools;

use App\Filament\Pages\PurchasesReport;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupPurchasesReportSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live Purchase Report figures for the logged-in shop this month. Leave query empty for line count and total purchase amount. Pass a product name for matching purchase lines. Does not return the full purchase line list.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Purchase Report figures cannot be read.';
        }

        if (! $user->can('View:PurchasesReport')) {
            return 'This user cannot open Purchase Report. Do not share Purchase Report figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);
        $start = now()->copy()->startOfMonth();
        $end = now()->copy()->endOfMonth()->startOfDay();

        $matchQuery = PurchasesReport::purchaseLinesQuery($start, $end)
            ->when($safeQuery !== '', function ($builder) use ($safeQuery): void {
                $builder->whereHas('product', function ($product) use ($safeQuery): void {
                    $product->where('product_name', 'like', '%'.$safeQuery.'%')
                        ->orWhere('product_code', 'like', '%'.$safeQuery.'%');
                });
            });

        $matchedCount = (clone $matchQuery)->count();
        $totalAmount = round((float) (clone $matchQuery)->sum('purchase_details.net_purchase_rate'), 2);

        if ($safeQuery === '') {
            return implode("\n", [
                'Purchase Report:',
                'Range: '.$start->toDateString().' – '.$end->toDateString(),
                'Line count: '.$matchedCount,
                'Total purchase amount: '.money($totalAmount),
                'The full purchase line list is on Purchase Report. This tool does not change any record.',
            ]);
        }

        $lines = (clone $matchQuery)->limit(10)->get();

        if ($lines->isEmpty()) {
            return 'No purchase line matched "'.$query.'".';
        }

        $output = [
            'Purchase Report:',
            'Range: '.$start->toDateString().' – '.$end->toDateString(),
            'Matched lines: '.$matchedCount,
            'Showing: '.$lines->count(),
            'Matched total: '.money($totalAmount),
        ];

        foreach ($lines as $line) {
            $date = $line->purchase?->date?->format('Y-m-d') ?? '—';

            $output[] = '- '.($line->product?->product_name ?: '—')
                .'; bill '.($line->purchase?->bill_no ?: '—')
                .'; date '.$date
                .'; quantity '.($line->qty_in_text ?: '—')
                .'; subtotal '.money((float) $line->net_purchase_rate);
        }

        if ($matchedCount > $lines->count()) {
            $output[] = 'More purchase lines matched. Ask with a more specific product name, or open Purchase Report.';
        }

        $output[] = 'The full purchase line list is on Purchase Report. This tool does not change any record.';

        return implode("\n", $output);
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
