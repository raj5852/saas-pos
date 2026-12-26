<?php

namespace App\Ai\Tools;

use App\Filament\Pages\DailyReport;
use App\Filament\Pages\SummaryReport;
use App\Models\Purchase;
use App\Models\ReturnList;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupDailyReportSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live Daily Report figures for the logged-in shop. Leave date empty for this month totals. Pass date as Y-m-d for that day. Returns sell amount, purchase amount, expenses, returned, gross profit, and net profit. Does not return the full daily table.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Daily Report figures cannot be read.';
        }

        if (! $user->can('View:DailyReport')) {
            return 'This user cannot open Daily Report. Do not share Daily Report figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'date' => ['nullable', 'string', 'max:10'],
        ]);

        $date = trim((string) ($validated['date'] ?? ''));

        if ($date !== '') {
            return $this->daySummary($date);
        }

        $rangeStart = now()->copy()->startOfMonth()->toDateString();
        $rangeEnd = now()->toDateString();
        $summary = SummaryReport::summaryForRange($rangeStart, $rangeEnd);
        $purchaseAmount = round((float) Purchase::query()
            ->whereBetween('date', [$rangeStart, $rangeEnd.' 23:59:59'])
            ->sum('payable'), 2);
        $returned = round((float) ReturnList::query()
            ->whereBetween('sale_date', [$rangeStart, $rangeEnd.' 23:59:59'])
            ->sum('total'), 2);

        return implode("\n", [
            'Daily Report:',
            'Range: '.$rangeStart.' – '.$rangeEnd,
            'Sell amount: '.money($summary['sale_amount']),
            'Purchase amount: '.money($purchaseAmount),
            'Expenses: '.money($summary['expense']),
            'Returned: '.money($returned),
            'Sell/Gross profit: '.signedMoney($summary['sell_profit']),
            'Net profit: '.signedMoney(round($summary['sell_profit'] - $summary['expense'], 2)),
            'The full daily table is on Daily Report. This tool does not change any record.',
        ]);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'date' => $schema->string(),
        ];
    }

    private function daySummary(string $date): string
    {
        $parsed = Carbon::createFromFormat('!Y-m-d', $date);

        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            return 'Use date as Y-m-d, such as 2026-12-25.';
        }

        $rows = DailyReport::dailyRows($parsed, $parsed);
        $row = $rows[0] ?? null;

        if ($row === null) {
            return 'No Daily Report row matched '.$date.'.';
        }

        return implode("\n", [
            'Daily Report:',
            'Date: '.$row['date'],
            'Sell amount: '.money($row['sell_amount']),
            'Purchase amount: '.money($row['purchase_amount']),
            'Expenses: '.money($row['expenses']),
            'Returned: '.money($row['returned']),
            'Sell/Gross profit: '.signedMoney($row['gross_profit']),
            'Net profit: '.signedMoney($row['net_profit']),
            'The full daily table is on Daily Report. This tool does not change any record.',
        ]);
    }
}
