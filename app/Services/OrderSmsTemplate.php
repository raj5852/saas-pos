<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Carbon;

class OrderSmsTemplate
{
    public static function defaultTemplate(): string
    {
        return "Thank you {customer_name}!\n"
            ."Bill No: {bill_no}\n"
            ."Total: {amount} Tk | Paid: {paid_amount} Tk | Due: {total_due} Tk\n"
            .'{company_name}';
    }

    /**
     * @return list<array{label: string, token: string}>
     */
    public static function placeholders(): array
    {
        return [
            ['label' => 'Customer Name', 'token' => '{customer_name}'],
            ['label' => 'Order Amount', 'token' => '{amount}'],
            ['label' => 'Paid Amount', 'token' => '{paid_amount}'],
            ['label' => 'Total Due', 'token' => '{total_due}'],
            ['label' => 'Bill No', 'token' => '{bill_no}'],
            ['label' => 'Order Date', 'token' => '{order_date}'],
            ['label' => 'Company Name', 'token' => '{company_name}'],
        ];
    }

    public static function renderSample(string $template): string
    {
        $replacements = [
            '{customer_name}' => 'Karim Mia',
            '{amount}' => '1,500.00',
            '{paid_amount}' => '1,000.00',
            '{total_due}' => '500.00',
            '{bill_no}' => '1024',
            '{order_date}' => '06 Dec 2026',
            '{company_name}' => 'Demo Store',
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    public static function renderForOrder(Order $order, Customer $customer, Setting $setting): string
    {
        $template = trim((string) ($setting->order_sms_template ?? ''));

        if ($template === '') {
            $template = self::defaultTemplate();
        }

        $orderDate = $order->date;

        if (! $orderDate instanceof Carbon) {
            $orderDate = Carbon::parse($order->date);
        }

        $companyName = trim((string) ($setting->company_name ?? ''));

        if ($companyName === '') {
            $companyName = (string) config('app.name');
        }

        $replacements = [
            '{customer_name}' => $customer->name,
            '{amount}' => self::formatMoney((float) $order->receivable),
            '{paid_amount}' => self::formatMoney((float) $order->paid),
            '{total_due}' => self::formatMoney((float) $order->due),
            '{bill_no}' => (string) $order->invoice_no,
            '{order_date}' => $orderDate->format('d M Y'),
            '{company_name}' => $companyName,
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    private static function formatMoney(float $amount): string
    {
        return number_format($amount, 2, '.', ',');
    }

    public static function estimatedParts(string $template): int
    {
        $template = trim($template);

        if ($template === '') {
            return 0;
        }

        return SmsPartCounter::partsForMessage(self::renderSample($template));
    }
}
