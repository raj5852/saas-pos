<?php

namespace App\Ai\Tools;

use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupRoleSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live role summary figures for the logged-in shop. Leave query empty for role count and up to 10 role names. Pass a role name for that role. Does not create, edit, or delete a role, and does not return permission lists or the owner role.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Role figures cannot be read.';
        }

        if (! $user->can('viewAny', Role::class)) {
            return 'This user cannot open Roles. Do not share role figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);

        $matchQuery = Role::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('name', '!=', Role::OWNER)
            ->when($safeQuery !== '', function ($builder) use ($safeQuery): void {
                $builder->where('name', 'like', '%'.$safeQuery.'%');
            });

        $matchedCount = (clone $matchQuery)->count();
        $roles = (clone $matchQuery)
            ->withCount('users')
            ->orderBy('name')
            ->limit(10)
            ->get();

        if ($roles->isEmpty()) {
            if ($safeQuery === '') {
                return 'This shop has no extra roles.';
            }

            return 'No role matched "'.$query.'".';
        }

        $lines = [
            'Role summary:',
            'Role count: '.Role::query()->where('tenant_id', $user->tenant_id)->where('name', '!=', Role::OWNER)->count(),
            'Matched roles: '.$matchedCount,
            'Showing: '.$roles->count(),
        ];

        foreach ($roles as $role) {
            $lines[] = '- '.$role->name.'; staff '.$role->users_count;
        }

        if ($matchedCount > $roles->count()) {
            $lines[] = 'More roles matched. Ask with a more specific name, or open Roles.';
        }

        $lines[] = 'The owner role is left out, same as the Roles list. Permission lists are on Roles. This tool does not create, edit, or delete a role.';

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
