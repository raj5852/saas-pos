<?php

namespace App\Ai\Tools;

use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupLowStockReportSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live Low Stock Report figures for the logged-in shop. Leave query empty for the low stock threshold, low stock count, and up to 10 low stock products. Pass a product name or code for that low stock product. Does not return the full low stock list.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Low Stock Report figures cannot be read.';
        }

        if (! $user->can('View:LowStockReport')) {
            return 'This user cannot open Low Stock Report. Do not share low stock figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);
        $threshold = (int) (Setting::query()->value('low_stock_quantity') ?? 0);

        $lowStockQuery = Product::query()
            ->with(['category', 'inventory'])
            ->whereHas('inventory', fn ($inventory) => $inventory->where('available_stock', '<=', $threshold))
            ->orderBy('product_name');

        $matchQuery = (clone $lowStockQuery)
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
                return 'Low stock quantity: '.$threshold.".\nThis shop has no low stock products.";
            }

            return 'No low stock product matched "'.$query.'".';
        }

        $lines = [
            'Low Stock Report:',
            'Low stock quantity: '.$threshold,
            'Low stock count: '.(clone $lowStockQuery)->count(),
            'Matched products: '.$matchedCount,
            'Showing: '.$products->count(),
        ];

        foreach ($products as $product) {
            $lines[] = '- '.$product->product_name
                .' ('.$product->product_code.')'
                .'; category '.($product->category?->name ?: '—')
                .'; available '.($product->inventory?->available_stock_in_text ?: '—');
        }

        if ($matchedCount > $products->count()) {
            $lines[] = 'More low stock products matched. Ask with a more specific name or code, or open Low Stock Report.';
        }

        $lines[] = 'The full low stock list is on Low Stock Report. This tool does not change any record.';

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
