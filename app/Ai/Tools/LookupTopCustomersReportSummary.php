<?php

namespace App\Ai\Tools;

use App\Filament\Pages\TopCustomersReport;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupTopCustomersReportSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live Top Customers figures for the logged-in shop this month. Leave query empty for the top 10 customers by total sell. Pass a customer name for that customer total sell. Does not return the full customer ranking.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Top Customers figures cannot be read.';
        }

        if (! $user->can('View:TopCustomersReport')) {
            return 'This user cannot open Top Customers. Do not share top customer figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);
        $start = now()->copy()->startOfMonth();
        $end = now()->copy()->endOfMonth()->startOfDay();

        $matchQuery = TopCustomersReport::topCustomersQuery($start, $end)
            ->when($safeQuery !== '', function ($builder) use ($safeQuery): void {
                $builder->where('name', 'like', '%'.$safeQuery.'%');
            });

        $matchedCount = (clone $matchQuery)->count();
        $customers = (clone $matchQuery)->limit(10)->get();

        if ($customers->isEmpty()) {
            if ($safeQuery === '') {
                return 'This month has no top customers.';
            }

            return 'No top customer matched "'.$query.'".';
        }

        $lines = [
            'Top Customers:',
            'Range: '.$start->toDateString().' – '.$end->toDateString(),
            'Matched customers: '.$matchedCount,
            'Showing: '.$customers->count(),
        ];

        foreach ($customers as $customer) {
            $lines[] = '- '.$customer->name.'; total sell '.money((float) ($customer->total_sell ?? 0));
        }

        if ($matchedCount > $customers->count()) {
            $lines[] = 'More customers matched. Ask with a more specific name, or open Top Customers.';
        }

        $lines[] = 'The full ranking is on Top Customers. This tool does not change any record.';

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
