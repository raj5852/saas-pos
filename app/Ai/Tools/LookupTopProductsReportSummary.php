<?php

namespace App\Ai\Tools;

use App\Filament\Pages\TopProductsReport;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupTopProductsReportSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live Top Products figures for the logged-in shop this month. Leave query empty for the top 10 products by sold quantity. Pass a product name or code for that product sold quantity. Does not return the full product ranking.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Top Products figures cannot be read.';
        }

        if (! $user->can('View:TopProductsReport')) {
            return 'This user cannot open Top Products. Do not share top product figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);
        $start = now()->copy()->startOfMonth();
        $end = now()->copy()->endOfMonth()->startOfDay();

        $matchQuery = TopProductsReport::topProductsQuery($start, $end)
            ->when($safeQuery !== '', function ($builder) use ($safeQuery): void {
                $builder->where(function ($inner) use ($safeQuery): void {
                    $inner->where('product_name', 'like', '%'.$safeQuery.'%')
                        ->orWhere('product_code', 'like', '%'.$safeQuery.'%');
                });
            });

        $matchedCount = (clone $matchQuery)->count();
        $products = (clone $matchQuery)->limit(10)->get();

        if ($products->isEmpty()) {
            if ($safeQuery === '') {
                return 'This month has no top products.';
            }

            return 'No top product matched "'.$query.'".';
        }

        $lines = [
            'Top Products:',
            'Range: '.$start->toDateString().' – '.$end->toDateString(),
            'Matched products: '.$matchedCount,
            'Showing: '.$products->count(),
        ];

        foreach ($products as $product) {
            $lines[] = '- '.$product->product_name
                .' ('.$product->product_code.')'
                .'; sold quantity '.$product->netSoldQuantity();
        }

        if ($matchedCount > $products->count()) {
            $lines[] = 'More products matched. Ask with a more specific name or code, or open Top Products.';
        }

        $lines[] = 'The full ranking is on Top Products. This tool does not change any record.';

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
