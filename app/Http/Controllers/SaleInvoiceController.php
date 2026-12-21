<?php

namespace App\Http\Controllers;

use App\Enums\CustomerLedgerType;
use App\Enums\InvoiceDesign;
use App\Enums\InvoiceLogoType;
use App\Filament\Pages\Pos;
use App\Filament\Pages\Sales;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

class SaleInvoiceController extends Controller
{
    public function __invoke(Order $order): View
    {
        $order->load(['customer', 'details.product', 'details.imeis']);

        $setting = Setting::current();
        $logoType = $setting->invoice_logo_type ?? InvoiceLogoType::Both;
        $logoUrl = filled($setting->logo)
            ? Storage::disk('public')->url($setting->logo)
            : null;
        $showLogo = filled($logoUrl) && in_array($logoType, [InvoiceLogoType::Logo, InvoiceLogoType::Both], true);
        $showName = $logoType !== InvoiceLogoType::Logo || ! $showLogo;
        $currency = filled($setting->currency) ? $setting->currency : 'BDT';

        $lines = $order->details
            ->map(fn (OrderDetail $detail): array => [
                'item' => $detail->product?->product_name ?? __('Item'),
                'qty' => $detail->qty_in_text,
                'unit' => '',
                'rate' => (float) $detail->price,
                'amount' => (float) $detail->net_amount,
                'imeis' => $detail->imeis
                    ->where('is_sold', true)
                    ->pluck('imei')
                    ->values()
                    ->all(),
            ])
            ->all();

        $grandTotal = round((float) $order->receivable, 2);
        $discount = round((float) $order->discount_amount, 2);
        $currentDue = round((float) $order->due, 2);
        $returned = round((float) $order->product_returned, 2);
        $totalDue = round($order->customer?->totalDue() ?? $currentDue, 2);
        $previousDue = round(max(0, $totalDue - $currentDue), 2);
        $note = $order->customer?->ledgers()
            ->where('ledgerable_type', $order->getMorphClass())
            ->where('ledgerable_id', $order->id)
            ->where('type', CustomerLedgerType::Sale)
            ->value('note');

        $invoiceView = ($setting->invoice_design ?? InvoiceDesign::A4)->invoiceView();

        return view($invoiceView, [
            'companyName' => $setting->company_name ?: 'Company name',
            'email' => $setting->email,
            'phone' => $setting->phone,
            'address' => $setting->address,
            'currency' => $currency,
            'logoUrl' => $logoUrl,
            'showLogo' => $showLogo,
            'showName' => $showName,
            'lines' => $lines,
            'totals' => $this->saleInvoiceTotals(
                grandTotal: $grandTotal,
                discount: $discount,
                paid: round((float) $order->paid, 2),
                previousDue: $previousDue,
                currentDue: $currentDue,
                returned: $returned,
                totalDue: $totalDue,
            ),
            'invoiceNumber' => (string) $order->invoice_no,
            'invoiceDate' => $order->date?->format('d M Y') ?? '',
            'note' => $note,
            'amountInWords' => $this->amountInWords($grandTotal),
            'showSignatures' => true,
            'preview' => false,
            'documentTitle' => 'Invoice '.$order->invoice_no,
            'receiptTitle' => 'Sale Invoice',
            'partyLabel' => 'Customer',
            'savedFlash' => 'sale_saved',
            'smsFlash' => 'sale_sms_not_sent',
            'invoiceActions' => [
                ['url' => Pos::getUrl(), 'label' => 'New Sale'],
                ['url' => Sales::getUrl(), 'label' => 'Sales List'],
            ],
            'chalanUrl' => route('sale-chalan.show', $order),
            'customer' => [
                'name' => $order->customer?->name ?? '',
                'address' => $order->customer?->address,
                'phone' => $order->customer?->phone,
            ],
        ]);
    }

    /**
     * @return array<string, float>
     */
    private function saleInvoiceTotals(
        float $grandTotal,
        float $discount,
        float $paid,
        float $previousDue,
        float $currentDue,
        float $returned,
        float $totalDue,
    ): array {
        $totals = [
            'Total' => round($grandTotal + $discount, 2),
        ];

        if ($discount != 0.0) {
            $totals['Discount'] = $discount;
        }

        $totals['Grand Total'] = $grandTotal;
        $totals['Total Paid'] = $paid;

        if ($previousDue > 0) {
            $totals['Previous Due'] = $previousDue;
            $totals['Current Due'] = $currentDue;
        }

        if ($returned > 0) {
            $totals['Returned'] = $returned;
        }

        $totals['Total Due'] = $totalDue;

        return $totals;
    }

    private function amountInWords(float $amount): string
    {
        $amount = round($amount, 2);
        $taka = (int) floor($amount);
        $paisa = (int) round(($amount - $taka) * 100);
        $words = ucfirst(Number::spell($taka)).' Taka';

        if ($paisa > 0) {
            $words .= ' and '.Number::spell($paisa).' Paisa';
        }

        return $words.' only';
    }
}
