<?php

namespace App\Ai\Tools;

use App\Filament\Pages\Sales;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupSaleSummary implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Look up live sales summary figures for the logged-in shop. Leave invoice_no empty for Sold Today, Today Received, Today Profit, and Total Sold. Sold Today and Total Sold are receivable minus product returned. Pass invoice_no for one bill receivable, product returned, net sale after returns, paid, due, and profit. Does not create, edit, return, or delete a sale, and does not return the full sales list.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return 'No shop user is logged in. Sales figures cannot be read.';
        }

        if (! $user->can('View:Sales')) {
            return 'This user cannot open Sales. Do not share sales figures. Tell the user to ask the shop owner.';
        }

        $validated = $request->validate([
            'invoice_no' => ['nullable', 'integer', 'min:1'],
        ]);

        $invoiceNo = $validated['invoice_no'] ?? null;

        if ($invoiceNo !== null) {
            return $this->invoiceSummary((int) $invoiceNo);
        }

        $summary = Sales::summaryFigures();

        return implode("\n", [
            'Sales summary:',
            'Sold Today: '.money($summary['sold_today']),
            'Today Received: '.money($summary['received_today']),
            'Today Profit: '.signedMoney($summary['profit_today']),
            'Total Sold: '.money($summary['total_sold']),
            'Sold Today and Total Sold are receivable minus product returned. These boxes ignore Sales table filters. The full bill list is on Sales. This tool does not create, edit, return, or delete a sale.',
        ]);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'invoice_no' => $schema->integer(),
        ];
    }

    private function invoiceSummary(int $invoiceNo): string
    {
        $order = Order::query()
            ->with('customer')
            ->where('invoice_no', $invoiceNo)
            ->first();

        if ($order === null) {
            return 'No sale matched invoice '.$invoiceNo.'.';
        }

        $customer = $order->customer?->name ?? '—';
        $receivable = round((float) $order->receivable, 2);
        $productReturned = round((float) $order->product_returned, 2);
        $netSale = round($receivable - $productReturned, 2);

        return implode("\n", [
            'Sale invoice '.$order->invoice_no.':',
            'Date: '.($order->date ? date('Y-m-d', strtotime((string) $order->date)) : '—'),
            'Customer: '.$customer,
            'Receivable: '.money($receivable),
            'Product Returned: '.money($productReturned),
            'Net sale: '.money($netSale),
            'Paid: '.money((float) $order->paid),
            'Due: '.money((float) $order->due),
            'Profit: '.signedMoney((float) $order->profit),
            'Status: '.(((float) $order->due === 0.0) ? 'Paid' : 'Due'),
            'Net sale is receivable minus product returned. This tool does not create, edit, return, or delete a sale.',
        ]);
    }
}
