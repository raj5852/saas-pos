<?php

namespace App\Ai\Tools;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupUnitSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live unit summary figures for the logged-in shop. Leave query empty for unit count, the default unit, and up to 10 units. Pass a unit name for that unit conversion. Does not create, edit, or delete a unit, and does not return the full unit list.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Unit figures cannot be read.';
        }

        if (! $user->can('viewAny', Unit::class)) {
            return 'This user cannot open Units. Do not share unit figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);

        $matchQuery = Unit::query()
            ->when($safeQuery !== '', function ($builder) use ($safeQuery): void {
                $builder->where('unit_name', 'like', '%'.$safeQuery.'%');
            });

        $matchedCount = (clone $matchQuery)->count();

        $units = (clone $matchQuery)
            ->with('relatedUnit')
            ->orderBy('unit_name')
            ->limit(10)
            ->get();

        if ($units->isEmpty()) {
            if ($safeQuery === '') {
                return 'This shop has no units.';
            }

            return 'No unit matched "'.$query.'".';
        }

        $lines = [
            'Unit summary:',
            'Unit count: '.Unit::query()->count(),
            'Matched units: '.$matchedCount,
            'Showing: '.$units->count(),
        ];

        $defaultUnit = Unit::query()->where('is_default', true)->value('unit_name');
        $lines[] = 'Default unit: '.($defaultUnit ?: '—');

        foreach ($units as $unit) {
            $lines[] = '- '.$unit->unit_name
                .'; related to '.($unit->relatedUnit?->unit_name ?: '—')
                .'; conversion '.($unit->subunitResult() ?: '—')
                .'; '.($unit->is_default ? 'default' : 'not default');
        }

        if ($matchedCount > $units->count()) {
            $lines[] = 'More units matched. Ask with a more specific name, or open Units.';
        }

        $lines[] = 'The full unit list is on Units. This tool does not create, edit, or delete a unit.';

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
