<?php

namespace App\Ai\Tools;

use App\Filament\Pages\ProfitLossReport;
use App\Filament\Pages\SummaryReport;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupProfitLossReportSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live Profit and Loss Report figures for the logged-in shop. Leave month empty for this year totals and this month. Pass month as Y-m for that month. A later month than this month is refused. Returns sales, cost of goods sold, gross profit, expenses, and net profit. Does not return the full month table.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Profit and Loss figures cannot be read.';
        }

        if (! $user->can('View:ProfitLossReport')) {
            return 'This user cannot open Profit & Loss Report. Do not share Profit and Loss figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'month' => ['nullable', 'string', 'max:7'],
        ]);

        $month = SummaryReport::normalizeMonthInput($validated['month'] ?? null);

        if (filled($validated['month'] ?? null) && $month === null) {
            return 'Use month as Y-m, such as 2026-01.';
        }

        if ($month !== null) {
            $start = SummaryReport::monthStart($month);

            if ($start !== null && $start->gt(now()->copy()->startOfMonth())) {
                return 'A later month than this month cannot be chosen. Use Y-m, such as '.now()->format('Y-m').'.';
            }

            return $this->monthSummary($month);
        }

        $yearStart = now()->copy()->startOfYear();
        $yearEnd = now()->copy()->startOfMonth();
        $yearSummary = SummaryReport::summaryForRange(
            $yearStart->toDateString(),
            $yearEnd->copy()->endOfMonth()->toDateString(),
        );

        $lines = [
            'Profit & Loss Report:',
            'Range: '.$yearStart->format('F Y').' – '.$yearEnd->format('F Y'),
            'Sales: '.money($yearSummary['sale_amount']),
            'Cost of Goods Sold: '.money($yearSummary['purchase_cost']),
            'Gross Profit: '.signedMoney($yearSummary['sell_profit']),
            'Expenses: '.money($yearSummary['expense']),
            'Net Profit: '.signedMoney(round($yearSummary['sell_profit'] - $yearSummary['expense'], 2)),
        ];

        $currentMonthRows = ProfitLossReport::monthlyRows($yearEnd, $yearEnd);
        $currentMonth = $currentMonthRows[0] ?? null;

        if ($currentMonth !== null) {
            $lines[] = 'This month: '.$currentMonth['month'];
            $lines[] = 'This month sales: '.money($currentMonth['sales']);
            $lines[] = 'This month cost of goods sold: '.money($currentMonth['cost_of_goods_sold']);
            $lines[] = 'This month gross profit: '.signedMoney($currentMonth['gross_profit']);
            $lines[] = 'This month expenses: '.money($currentMonth['expenses']);
            $lines[] = 'This month net profit: '.signedMoney($currentMonth['net_profit']);
        }

        $lines[] = 'The full month table is on Profit & Loss Report. This tool does not change any record.';

        return implode("\n", $lines);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'month' => $schema->string(),
        ];
    }

    private function monthSummary(string $month): string
    {
        $start = SummaryReport::monthStart($month);

        if ($start === null) {
            return 'Use month as Y-m, such as 2026-01.';
        }

        $rows = ProfitLossReport::monthlyRows($start, $start);
        $row = $rows[0] ?? null;

        if ($row === null) {
            return 'No Profit and Loss row matched '.$month.'.';
        }

        return implode("\n", [
            'Profit & Loss Report:',
            'Month: '.$row['month'],
            'Sales: '.money($row['sales']),
            'Cost of Goods Sold: '.money($row['cost_of_goods_sold']),
            'Gross Profit: '.signedMoney($row['gross_profit']),
            'Expenses: '.money($row['expenses']),
            'Net Profit: '.signedMoney($row['net_profit']),
            'The full month table is on Profit & Loss Report. This tool does not change any record.',
        ]);
    }
}
