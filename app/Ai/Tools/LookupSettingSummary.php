<?php

namespace App\Ai\Tools;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupSettingSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live Settings figures for the logged-in shop: company name, phone, currency, language, panel color, low stock quantity, IMEI, invoice design, and SMS count. Does not save settings or return the order SMS template.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Settings figures cannot be read.';
        }

        if (! $user->can('View:Settings')) {
            return 'This user cannot open Settings. Do not share settings figures. Tell the user to ask the shop owner.';
        }

        $setting = Setting::query()->first();

        return implode("\n", [
            'Settings:',
            'Company name: '.($setting?->company_name ?: '—'),
            'Phone: '.($setting?->phone ?: '—'),
            'Currency: '.($setting?->currency ?: 'BDT'),
            'Language: '.($setting?->locale?->value ?? 'en'),
            'Panel color: '.($setting?->primary_color?->value ?? 'amber'),
            'Low stock quantity: '.($setting?->low_stock_quantity ?? 0),
            'Has IMEI: '.(($setting?->has_imei ?? false) ? 'yes' : 'no'),
            'Has variant: '.(($setting?->has_variant ?? false) ? 'yes' : 'no'),
            'Invoice design: '.($setting?->invoice_design?->value ?? 'a4'),
            'SMS count: '.($setting?->sms_count ?? 0),
            'This tool does not save settings or return the order SMS template.',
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
