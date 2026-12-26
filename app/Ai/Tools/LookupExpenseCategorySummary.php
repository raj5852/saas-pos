<?php

namespace App\Ai\Tools;

use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupExpenseCategorySummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live expense category summary figures for the logged-in shop. Leave query empty for category count and up to 10 categories with expense totals. Pass a category name for that category expense count and total amount. Does not create, edit, or delete an expense category, and does not return the full category list.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Expense category figures cannot be read.';
        }

        if (! $user->can('viewAny', ExpenseCategory::class)) {
            return 'This user cannot open Expense Categories. Do not share expense category figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);

        $matchQuery = ExpenseCategory::query()
            ->when($safeQuery !== '', function ($builder) use ($safeQuery): void {
                $builder->where('name', 'like', '%'.$safeQuery.'%');
            });

        $matchedCount = (clone $matchQuery)->count();

        $categories = (clone $matchQuery)
            ->withCount('expenses')
            ->withSum('expenses as expenses_total_amount', 'expense_amount')
            ->orderBy('name')
            ->limit(10)
            ->get();

        if ($categories->isEmpty()) {
            if ($safeQuery === '') {
                return 'This shop has no expense categories.';
            }

            return 'No expense category matched "'.$query.'".';
        }

        $lines = [
            'Expense category summary:',
            'Expense category count: '.ExpenseCategory::query()->count(),
            'Matched categories: '.$matchedCount,
            'Showing: '.$categories->count(),
        ];

        foreach ($categories as $category) {
            $lines[] = '- '.$category->name
                .'; expenses '.$category->expenses_count
                .'; total '.money((float) ($category->expenses_total_amount ?? 0));
        }

        if ($matchedCount > $categories->count()) {
            $lines[] = 'More expense categories matched. Ask with a more specific name, or open Expense Categories.';
        }

        $lines[] = 'The full expense category list is on Expense Categories. This tool does not create, edit, or delete an expense category.';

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
