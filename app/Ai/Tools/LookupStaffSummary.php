<?php

namespace App\Ai\Tools;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupStaffSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live staff summary figures for the logged-in shop. Leave query empty for staff count and up to 10 staff names with roles. Pass a staff name for that staff member. Does not create, edit, or delete staff, and does not return passwords.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Staff figures cannot be read.';
        }

        if (! $user->can('viewAny', User::class)) {
            return 'This user cannot open Staff. Do not share staff figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);

        $matchQuery = User::query()
            ->where('is_superadmin', false)
            ->where('tenant_id', $user->tenant_id)
            ->when($safeQuery !== '', function ($builder) use ($safeQuery): void {
                $builder->where('name', 'like', '%'.$safeQuery.'%');
            });

        $matchedCount = (clone $matchQuery)->count();
        $staff = (clone $matchQuery)
            ->with('roles')
            ->orderBy('name')
            ->limit(10)
            ->get();

        if ($staff->isEmpty()) {
            if ($safeQuery === '') {
                return 'This shop has no staff.';
            }

            return 'No staff matched "'.$query.'".';
        }

        $lines = [
            'Staff summary:',
            'Staff count: '.User::query()->where('is_superadmin', false)->where('tenant_id', $user->tenant_id)->count(),
            'Matched staff: '.$matchedCount,
            'Showing: '.$staff->count(),
        ];

        foreach ($staff as $member) {
            $role = $member->roles->pluck('name')->filter()->implode(', ');

            $lines[] = '- '.$member->name.'; role '.($role !== '' ? $role : '—');
        }

        if ($matchedCount > $staff->count()) {
            $lines[] = 'More staff matched. Ask with a more specific name, or open Staff.';
        }

        $lines[] = 'The full staff list is on Staff. This tool does not create, edit, or delete staff.';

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
