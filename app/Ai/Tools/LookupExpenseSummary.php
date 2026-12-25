<?php

namespace App\Ai\Tools;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupExpenseSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live expense summary figures for the logged-in shop. Leave query empty for today expense total, today count, total expense, and expense count. Pass an expense name or category for matching expenses. Does not create, edit, or delete an expense, and does not return the full expense list.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Expense figures cannot be read.';
        }

        if (! $user->can('viewAny', Expense::class)) {
            return 'This user cannot open Expenses. Do not share expense figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);

        if ($safeQuery !== '') {
            return $this->expenseSummary($query, $safeQuery);
        }

        $today = Expense::query()->whereDate('expense_date', now()->toDateString());

        return implode("\n", [
            'Expense summary:',
            'Today expense total: '.money((float) $today->clone()->sum('expense_amount')),
            'Today expense count: '.$today->clone()->count(),
            'Total expense: '.money((float) Expense::query()->sum('expense_amount')),
            'Expense count: '.Expense::query()->count(),
            'The full expense list is on Expenses. This tool does not create, edit, or delete an expense.',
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

    private function expenseSummary(string $query, string $safeQuery): string
    {
        $matchQuery = Expense::query()
            ->where(function ($builder) use ($safeQuery): void {
                $builder->where('expense_name', 'like', '%'.$safeQuery.'%')
                    ->orWhereHas('expenseCategory', function ($category) use ($safeQuery): void {
                        $category->where('name', 'like', '%'.$safeQuery.'%');
                    });
            });

        $matchedCount = (clone $matchQuery)->count();

        $expenses = (clone $matchQuery)
            ->with(['expenseCategory', 'account'])
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        if ($expenses->isEmpty()) {
            return 'No expense matched "'.$query.'".';
        }

        $lines = [
            'Expenses matching "'.$query.'":',
            'Matched expenses: '.$matchedCount,
            'Showing: '.$expenses->count(),
            'Matched total: '.money((float) (clone $matchQuery)->sum('expense_amount')),
        ];

        foreach ($expenses as $expense) {
            $date = $expense->expense_date?->format('Y-m-d') ?? '—';

            $lines[] = '- '.$expense->expense_name
                .'; date '.$date
                .'; category '.($expense->expenseCategory?->name ?: '—')
                .'; account '.($expense->account?->name ?: '—')
                .'; amount '.money((float) $expense->expense_amount);
        }

        if ($matchedCount > $expenses->count()) {
            $lines[] = 'More expenses matched. Ask with a more specific name, or open Expenses.';
        }

        $lines[] = 'This tool does not create, edit, or delete an expense.';

        return implode("\n", $lines);
    }
}
