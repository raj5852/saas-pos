<?php

namespace App\Ai\Tools;

use App\Models\Category;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupCategorySummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live category summary figures for the logged-in shop. Leave query empty for category count and up to 10 categories with product counts. Pass a category name for that category product count. Does not create, edit, or delete a category, and does not return the full category list.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Category figures cannot be read.';
        }

        if (! $user->can('viewAny', Category::class)) {
            return 'This user cannot open Categories. Do not share category figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);

        $matchQuery = Category::query()
            ->when($safeQuery !== '', function ($builder) use ($safeQuery): void {
                $builder->where('name', 'like', '%'.$safeQuery.'%');
            });

        $matchedCount = (clone $matchQuery)->count();

        $categories = (clone $matchQuery)
            ->withCount('products')
            ->orderBy('name')
            ->limit(10)
            ->get();

        if ($categories->isEmpty()) {
            if ($safeQuery === '') {
                return 'This shop has no categories.';
            }

            return 'No category matched "'.$query.'".';
        }

        $lines = [
            'Category summary:',
            'Category count: '.Category::query()->count(),
            'Matched categories: '.$matchedCount,
            'Showing: '.$categories->count(),
        ];

        foreach ($categories as $category) {
            $lines[] = '- '.$category->name.'; products '.$category->products_count;
        }

        if ($matchedCount > $categories->count()) {
            $lines[] = 'More categories matched. Ask with a more specific name, or open Categories.';
        }

        $lines[] = 'The full category list is on Categories. This tool does not create, edit, or delete a category.';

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
