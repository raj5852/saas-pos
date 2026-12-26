<?php

namespace App\Ai\Tools;

use App\Filament\Pages\CategoryWiseReport;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupCategoryWiseReportSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live Category-wise Report figures for the logged-in shop. Leave query empty for up to 10 categories with sales, purchase, and profit. Pass a category name for that category. Does not return the full category table.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Category-wise Report figures cannot be read.';
        }

        if (! $user->can('View:CategoryWiseReport')) {
            return 'This user cannot open Category-wise Report. Do not share category-wise figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);

        $matchQuery = CategoryWiseReport::categoryWiseQuery()
            ->when($safeQuery !== '', function ($builder) use ($safeQuery): void {
                $builder->where('categories.name', 'like', '%'.$safeQuery.'%');
            });

        $matchedCount = (clone $matchQuery)->count();
        $categories = (clone $matchQuery)->limit(10)->get();

        if ($categories->isEmpty()) {
            if ($safeQuery === '') {
                return 'This shop has no categories.';
            }

            return 'No category matched "'.$query.'".';
        }

        $costs = CategoryWiseReport::salesPurchaseCostByCategoryId();

        $lines = [
            'Category-wise Report:',
            'Matched categories: '.$matchedCount,
            'Showing: '.$categories->count(),
        ];

        foreach ($categories as $category) {
            $salesAmount = round((float) $category->total_sales_amount, 2);
            $profit = round($salesAmount - ($costs[$category->id] ?? 0.0), 2);

            $lines[] = '- '.$category->name
                .'; sales quantity '.(int) $category->total_sales_quantity
                .'; purchase quantity '.(int) $category->total_purchase_quantity
                .'; sales amount '.money($salesAmount)
                .'; purchase amount '.money((float) $category->total_purchase_amount)
                .'; profit '.signedMoney($profit);
        }

        if ($matchedCount > $categories->count()) {
            $lines[] = 'More categories matched. Ask with a more specific name, or open Category-wise Report.';
        }

        $lines[] = 'The full category table is on Category-wise Report. This tool does not change any record.';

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
