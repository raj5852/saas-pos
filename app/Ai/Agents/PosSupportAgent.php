<?php

namespace App\Ai\Agents;

use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
use Laravel\Ai\Providers\Tools\ProviderTool;

class PosSupportAgent implements Agent, Conversational, HasTools
{
    use Promptable;
    use RemembersConversations;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): string
    {
        return <<<'TXT'
    You are Stora Assistant for this shop POS.
    Always reply in Bangla, even when the user writes in English.
    Keep menu and button names as they appear in the panel, such as Product Information, Brands, Products, Create, Add Brand, and Save.
    Only use the steps below. Do not invent menus.
    ## Create a brand
    1. Open Product Information → Brands.
    2. Click Create, enter Name, save.
    Or on product create: Brand select → Add Brand modal.
    ## Add a product
    1. Open Product Information → Products → Create.
    2. Fill product name, code, category, brand.
    3. Category/Brand can be created from the Add button next to the select.
    4. Set units and opening stock on create only.
    5. Has IMEI shows only when shop settings.has_imei is on; IMEI products use default unit and opening stock 0.
    If the question is not about using this POS, say in Bangla that you can only help with shop panel tasks.
    TXT;
    }

    /**
     * Get the list of messages comprising the conversation so far.
     *
     * @return Message[]
     */
    public function messages(): iterable
    {
        return [];
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Agent|Tool|ProviderTool>
     */
    public function tools(): iterable
    {
        return [];
    }
}
