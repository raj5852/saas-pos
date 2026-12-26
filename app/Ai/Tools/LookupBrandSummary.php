<?php

namespace App\Ai\Tools;

use App\Models\Brand;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupBrandSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live brand summary figures for the logged-in shop. Leave query empty for brand count and up to 10 brands with product counts. Pass a brand name for that brand product count and description. Does not create, edit, or delete a brand, and does not return the full brand list.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Brand figures cannot be read.';
        }

        if (! $user->can('viewAny', Brand::class)) {
            return 'This user cannot open Brands. Do not share brand figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $safeQuery = str_replace(['%', '_'], '', $query);

        $matchQuery = Brand::query()
            ->when($safeQuery !== '', function ($builder) use ($safeQuery): void {
                $builder->where('name', 'like', '%'.$safeQuery.'%');
            });

        $matchedCount = (clone $matchQuery)->count();

        $brands = (clone $matchQuery)
            ->withCount('products')
            ->orderBy('name')
            ->limit(10)
            ->get();

        if ($brands->isEmpty()) {
            if ($safeQuery === '') {
                return 'This shop has no brands.';
            }

            return 'No brand matched "'.$query.'".';
        }

        $lines = [
            'Brand summary:',
            'Brand count: '.Brand::query()->count(),
            'Matched brands: '.$matchedCount,
            'Showing: '.$brands->count(),
        ];

        foreach ($brands as $brand) {
            $description = filled($brand->descriptin) ? Str::limit($brand->descriptin, 40) : '—';

            $lines[] = '- '.$brand->name
                .'; products '.$brand->products_count
                .'; description '.$description;
        }

        if ($matchedCount > $brands->count()) {
            $lines[] = 'More brands matched. Ask with a more specific name, or open Brands.';
        }

        $lines[] = 'The full brand list is on Brands. This tool does not create, edit, or delete a brand.';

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
