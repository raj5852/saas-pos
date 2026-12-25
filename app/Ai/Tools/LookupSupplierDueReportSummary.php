<?php

namespace App\Ai\Tools;

use App\Filament\Pages\SupplierDueReport;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupSupplierDueReportSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live Supplier Due Report figures for the logged-in shop. Leave query empty for due supplier count, total due, and up to 10 due suppliers. Pass a supplier name or phone for that due supplier. Does not return the full due list.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Supplier Due Report figures cannot be read.';
        }

        if (! $user->can('View:SupplierDueReport')) {
            return 'This user cannot open Supplier Due Report. Do not share supplier due figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);

        $matchQuery = SupplierDueReport::dueSuppliersQuery()
            ->when($safeQuery !== '', function ($builder) use ($safeQuery): void {
                $builder->where(function ($inner) use ($safeQuery): void {
                    $inner->where('name', 'like', '%'.$safeQuery.'%')
                        ->orWhere('phone', 'like', '%'.$safeQuery.'%');
                });
            });

        $matchedCount = (clone $matchQuery)->count();
        $suppliers = (clone $matchQuery)->limit(10)->get();

        if ($suppliers->isEmpty()) {
            if ($safeQuery === '') {
                return 'This shop has no supplier due.';
            }

            return 'No due supplier matched "'.$query.'".';
        }

        $totalDue = Supplier::sumListedTotalDue(
            DB::query()->fromSub(
                SupplierDueReport::dueSuppliersQuery()->toBase(),
                'due_suppliers',
            ),
        );

        $lines = [
            'Supplier Due Report:',
            'Due supplier count: '.SupplierDueReport::dueSuppliersQuery()->count(),
            'Total due: '.money($totalDue),
            'Matched suppliers: '.$matchedCount,
            'Showing: '.$suppliers->count(),
        ];

        foreach ($suppliers as $supplier) {
            $phone = filled($supplier->phone) ? $supplier->phone : '—';

            $lines[] = '- '.$supplier->name
                .'; phone '.$phone
                .'; invoice due '.money($supplier->purchaseDue())
                .'; direct due '.money($supplier->directDue())
                .'; total due '.money($supplier->totalDue());
        }

        if ($matchedCount > $suppliers->count()) {
            $lines[] = 'More due suppliers matched. Ask with a more specific name or phone, or open Supplier Due Report.';
        }

        $lines[] = 'The full due list is on Supplier Due Report. This tool does not change any record.';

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
