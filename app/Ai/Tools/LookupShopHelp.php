<?php

namespace App\Ai\Tools;

use App\Ai\Knowledge\ShopHelpCatalog;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupShopHelp implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up full shop panel help for one or more pages. Pass the page name, Bangla name, or the user question. Returns what, why, where, how, page contents, links, sample questions, and a matching tutorial video when one exists. Does not return live database figures.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        return ShopHelpCatalog::lookup((string) ($request['query'] ?? ''));
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->required(),
        ];
    }
}
