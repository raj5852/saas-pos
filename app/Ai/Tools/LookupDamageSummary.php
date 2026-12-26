<?php

namespace App\Ai\Tools;

use App\Models\Damage;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupDamageSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live damage summary figures for the logged-in shop. Leave query empty for today damage count and total damage count. Pass a product name or code for that product damaged quantity. Does not record or delete damage, and does not return the full damage list.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Damage figures cannot be read.';
        }

        if (! $user->can('viewAny', Damage::class)) {
            return 'This user cannot open Damages. Do not share damage figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);

        if ($safeQuery !== '') {
            return $this->productSummary($query, $safeQuery);
        }

        $summary = Damage::summaryFigures();

        return implode("\n", [
            'Damage summary:',
            'Damage count today: '.$summary['damage_count_today'],
            'Damage count: '.$summary['damage_count'],
            'The full damage list is on Damages. This tool does not record or delete damage.',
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
            'Damage for matching products:',
            'Matched products: '.$matchedCount,
            'Showing: '.$products->count(),
        ];

        foreach ($products as $product) {
            $damageCount = Damage::query()->where('product_id', $product->id)->count();
            $lines[] = '- '.$product->product_name
                .' ('.$product->product_code.')'
                .'; damaged '.($product->inventory?->damaged_in_text ?: '—')
                .'; damage records '.$damageCount;
        }

        if ($matchedCount > $products->count()) {
            $lines[] = 'More products matched. Ask with a more specific name or code, or open Damages.';
        }

        $lines[] = 'This tool does not record or delete damage.';

        return implode("\n", $lines);
    }
}
