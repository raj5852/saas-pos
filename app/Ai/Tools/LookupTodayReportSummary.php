<?php

namespace App\Ai\Tools;

use App\Filament\Pages\TodayReport;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupTodayReportSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live Today Report figures for the logged-in shop: sale amount, purchase cost, expense, and sell profit for today. Does not return top sale products or change any record.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Today Report figures cannot be read.';
        }

        if (! $user->can('View:TodayReport')) {
            return 'This user cannot open Today Report. Do not share Today Report figures. Tell the user to ask the shop owner.';
        }

        $summary = TodayReport::summaryForDate(now()->toDateString());

        return implode("\n", [
            'Today Report:',
            'Date: '.now()->toDateString(),
            'Sale Amount: '.money($summary['sale_amount']),
            'Purchase Cost: '.money($summary['purchase_cost']),
            'Expense: '.money($summary['expense']),
            'Sell Profit: '.signedMoney($summary['sell_profit']),
            'Top sale products are on Today Report. This tool does not change any record.',
        ]);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
