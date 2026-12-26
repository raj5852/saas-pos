<?php

namespace App\Ai\Tools;

use App\Models\Owner;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupOwnerSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live owner investment figures for the logged-in shop. Pass an owner name to search one owner, or leave name empty for every owner, invested, withdrawn, balance, and the totals. Does not create, edit, or delete an owner, and does not add or withdraw money.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Owner figures cannot be read.';
        }

        if (! $user->can('viewAny', Owner::class)) {
            return 'This user cannot open Owners. Do not share owner figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $name = trim((string) ($validated['name'] ?? ''));
        $safeName = str_replace(['%', '_'], '', $name);

        $matchQuery = Owner::query()
            ->when($safeName !== '', function ($query) use ($safeName): void {
                $query->where('name', 'like', '%'.$safeName.'%');
            });

        $matchedCount = (clone $matchQuery)->count();

        $owners = (clone $matchQuery)
            ->orderBy('name')
            ->limit(20)
            ->get(['name', 'mobile', 'invested', 'withdrawn']);

        if ($owners->isEmpty()) {
            if ($safeName === '') {
                return 'This shop has no owners.';
            }

            $availableCount = Owner::query()->count();
            $available = Owner::query()
                ->orderBy('name')
                ->limit(20)
                ->pluck('name')
                ->all();

            $message = 'No owner matched "'.$name.'". Available owners: '.($available === [] ? 'none' : implode(', ', $available)).'.';

            if ($availableCount > count($available)) {
                $message .= ' More owners exist. Ask with a more specific name, or open Owners.';
            }

            return $message;
        }

        $matchedInvested = (float) (clone $matchQuery)->sum('invested');
        $matchedWithdrawn = (float) (clone $matchQuery)->sum('withdrawn');

        $lines = [
            'Owner summary:',
            'Matched owners: '.$matchedCount,
            'Showing: '.$owners->count(),
        ];

        foreach ($owners as $owner) {
            $invested = (float) $owner->invested;
            $withdrawn = (float) $owner->withdrawn;
            $mobile = filled($owner->mobile) ? $owner->mobile : '—';

            $lines[] = '- '.$owner->name
                .'; mobile '.$mobile
                .'; invested '.money($invested)
                .'; withdrawn '.money($withdrawn)
                .'; balance '.signedMoney($invested - $withdrawn);
        }

        $lines[] = 'Matched invested: '.money($matchedInvested);
        $lines[] = 'Matched withdrawn: '.money($matchedWithdrawn);
        $lines[] = 'Matched balance: '.signedMoney($matchedInvested - $matchedWithdrawn);

        if ($matchedCount > $owners->count()) {
            $lines[] = 'More owners matched. Ask with a more specific name, or open Owners.';
        }

        if ($safeName === '') {
            $shopInvested = (float) Owner::query()->sum('invested');
            $shopWithdrawn = (float) Owner::query()->sum('withdrawn');
            $lines[] = 'Shop total invested: '.money($shopInvested);
            $lines[] = 'Shop total withdrawn: '.money($shopWithdrawn);
            $lines[] = 'Shop total owner balance: '.signedMoney($shopInvested - $shopWithdrawn);
            $lines[] = 'Owner count: '.Owner::query()->count();
        }

        $lines[] = 'This tool does not create, edit, or delete an owner, and does not add or withdraw money.';

        return implode("\n", $lines);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string(),
        ];
    }
}
