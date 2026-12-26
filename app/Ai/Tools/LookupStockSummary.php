<?php

namespace App\Ai\Tools;

use App\Filament\Pages\ProductStock;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupStockSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live stock summary figures for the logged-in shop. Leave query empty for product count, total sell value, and total purchase value. Pass a product name or code for that product available stock, damaged, sell value, and purchase value. Does not change stock, and does not return the full stock list or IMEI tags.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Stock figures cannot be read.';
        }

        if (! $user->can('View:ProductStock')) {
            return 'This user cannot open Stock. Do not share stock figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);

        if ($safeQuery !== '') {
            return $this->productSummary($query, $safeQuery);
        }

        $summary = ProductStock::summaryFigures();

        return implode("\n", [
            'Stock summary:',
            'Product count: '.$summary['product_count'],
            'Total sell value: '.money($summary['sale_value']),
            'Total purchase value: '.money($summary['purchase_value']),
            'The full stock list is on Stock. This tool does not change stock or list IMEI tags.',
        ]);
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

    private function productSummary(string $query, string $safeQuery): string
    {
        $matchQuery = Product::query()
            ->where(function ($builder) use ($safeQuery): void {
                $builder->where('product_name', 'like', '%'.$safeQuery.'%')
                    ->orWhere('product_code', 'like', '%'.$safeQuery.'%');
            });

        $matchedCount = (clone $matchQuery)->count();

        $products = (clone $matchQuery)
            ->with('inventory')
            ->orderBy('product_name')
            ->limit(10)
            ->get();

        if ($products->isEmpty()) {
            return 'No product matched "'.$query.'".';
        }

        $lines = [
            'Stock for matching products:',
            'Matched products: '.$matchedCount,
            'Showing: '.$products->count(),
        ];

        foreach ($products as $product) {
            $inventory = $product->inventory;
            $lines[] = '- '.$product->product_name
                .' ('.$product->product_code.')'
                .'; available '.($inventory?->available_stock_in_text ?: '—')
                .'; damaged '.($inventory?->damaged_in_text ?: '—')
                .'; sell value '.money((float) ($inventory?->sale_value ?? 0))
                .'; purchase value '.money((float) ($inventory?->purchase_value ?? 0));
        }

        if ($matchedCount > $products->count()) {
            $lines[] = 'More products matched. Ask with a more specific name or code, or open Stock.';
        }

        $lines[] = 'This tool does not change stock or list IMEI tags.';

        return implode("\n", $lines);
    }
}
