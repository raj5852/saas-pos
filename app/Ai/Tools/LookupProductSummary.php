<?php

namespace App\Ai\Tools;

use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupProductSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live product catalog figures for the logged-in shop. Leave query empty for product count and IMEI product count. Pass a product name or code for that product price, cost, category, brand, units, and IMEI flag. Does not create, edit, or delete a product, and does not return the full product list, stock quantities, or IMEI tags.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Product figures cannot be read.';
        }

        if (! $user->can('viewAny', Product::class)) {
            return 'This user cannot open Products. Do not share product figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);

        if ($safeQuery !== '') {
            return $this->productSummary($query, $safeQuery);
        }

        return implode("\n", [
            'Product summary:',
            'Product count: '.Product::query()->count(),
            'IMEI product count: '.Product::query()->where('has_imei', true)->count(),
            'The full product list is on Products. Stock quantities are on Stock. This tool does not create, edit, or delete a product, and does not list IMEI tags.',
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
            ->with(['category', 'brand'])
            ->orderBy('product_name')
            ->limit(10)
            ->get();

        if ($products->isEmpty()) {
            return 'No product matched "'.$query.'".';
        }

        $lines = [
            'Catalog for matching products:',
            'Matched products: '.$matchedCount,
            'Showing: '.$products->count(),
        ];

        foreach ($products as $product) {
            $subUnit = filled($product->sub_unit_name) ? $product->sub_unit_name : '—';
            $subPrice = $product->sub_unit_sale_price === null
                ? '—'
                : money((float) $product->sub_unit_sale_price);

            $lines[] = '- '.$product->product_name
                .' ('.$product->product_code.')'
                .'; category '.($product->category?->name ?: '—')
                .'; brand '.($product->brand?->name ?: '—')
                .'; price '.money((float) $product->sale_price)
                .'; cost '.money((float) $product->purchase_cost)
                .'; unit '.($product->main_unit_name ?: '—')
                .'; sub unit '.$subUnit
                .'; sub unit price '.$subPrice
                .'; IMEI '.($product->has_imei ? 'yes' : 'no');
        }

        if ($matchedCount > $products->count()) {
            $lines[] = 'More products matched. Ask with a more specific name or code, or open Products.';
        }

        $lines[] = 'Stock quantities are on Stock. This tool does not create, edit, or delete a product, and does not list IMEI tags.';

        return implode("\n", $lines);
    }
}
