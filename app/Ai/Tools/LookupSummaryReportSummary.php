<?php

namespace App\Ai\Tools;

use App\Filament\Pages\SummaryReport;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupSummaryReportSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live Summary Report figures for the logged-in shop. Leave months empty for January through this month. Pass start_month and end_month as Y-m for that range. A later month than this month is refused. Returns sale amount, purchase cost, expense, and sell profit. Does not return top sale products or the month table.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Summary Report figures cannot be read.';
        }

        if (! $user->can('View:SummaryReport')) {
            return 'This user cannot open Summary Report. Do not share Summary Report figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'start_month' => ['nullable', 'string', 'max:7'],
            'end_month' => ['nullable', 'string', 'max:7'],
        ]);

        $startMonth = SummaryReport::normalizeMonthInput($validated['start_month'] ?? null)
            ?? now()->copy()->startOfYear()->format('Y-m');
        $endMonth = SummaryReport::normalizeMonthInput($validated['end_month'] ?? null)
            ?? now()->format('Y-m');

        $start = SummaryReport::monthStart($startMonth);
        $end = SummaryReport::monthStart($endMonth);
        $currentMonth = now()->copy()->startOfMonth();

        if ($start === null || $end === null || $end->lt($start)) {
            return 'End month must be on or after start month. Use Y-m, such as 2026-01.';
        }

        if ($start->gt($currentMonth) || $end->gt($currentMonth)) {
            return 'A later month than this month cannot be chosen. Use Y-m, such as '.$currentMonth->format('Y-m').'.';
        }

        if ($start->diffInMonths($end) + 1 > 60) {
            return 'You can select at most 5 years (60 months).';
        }

        $rangeStart = $start->toDateString();
        $rangeEnd = $end->copy()->endOfMonth()->toDateString();
        $summary = SummaryReport::summaryForRange($rangeStart, $rangeEnd);

        return implode("\n", [
            'Summary Report:',
            'Range: '.Carbon::parse($rangeStart)->format('F Y').' – '.Carbon::parse($rangeEnd)->format('F Y'),
            'Sale Amount: '.money($summary['sale_amount']),
            'Purchase Cost: '.money($summary['purchase_cost']),
            'Expense: '.money($summary['expense']),
            'Sell Profit: '.signedMoney($summary['sell_profit']),
            'Top sale products are on Summary Report. This tool does not change any record.',
        ]);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'start_month' => $schema->string(),
            'end_month' => $schema->string(),
        ];
    }
}
