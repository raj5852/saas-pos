<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceDesign;
use App\Enums\InvoiceLogoType;
use App\Enums\SupplierLedgerType;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;

class PurchaseInvoiceController extends Controller
{
    public function __invoke(Purchase $purchase): View
    {
        $purchase->load(['supplier', 'details.product', 'details.imeis']);

        $setting = Setting::current();
        $logoType = $setting->invoice_logo_type ?? InvoiceLogoType::Both;
        $logoUrl = filled($setting->logo)
            ? Storage::disk('public')->url($setting->logo)
            : null;
        $showLogo = filled($logoUrl) && in_array($logoType, [InvoiceLogoType::Logo, InvoiceLogoType::Both], true);
        $showName = $logoType !== InvoiceLogoType::Logo || ! $showLogo;
        $currency = filled($setting->currency) ? $setting->currency : 'BDT';

        $lines = $purchase->details
            ->map(fn (PurchaseDetail $detail): array => [
                'item' => $detail->product?->product_name ?? __('Item'),
                'qty' => $detail->qty_in_text,
                'unit' => '',
                'rate' => (float) $detail->purchase_rate,
                'amount' => (float) $detail->net_purchase_rate,
                'imeis' => $detail->imeis
                    ->pluck('imei')
                    ->values()
                    ->all(),
            ])
            ->all();

        $total = round((float) $purchase->payable, 2);
        $note = $purchase->supplier?->ledgers()
            ->where('ledgerable_type', $purchase->getMorphClass())
            ->where('ledgerable_id', $purchase->id)
            ->where('type', SupplierLedgerType::Purchase)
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
            'totals' => [
                'Grand Total' => $total,
                'Paid' => round((float) $purchase->paid, 2),
                'Due' => round((float) $purchase->due, 2),
            ],
            'invoiceNumber' => (string) $purchase->bill_no,
            'invoiceDate' => $purchase->date?->format('d M Y') ?? '',
            'note' => $note,
            'preview' => false,
            'customer' => [
                'name' => $purchase->supplier?->name ?? '',
                'address' => $purchase->supplier?->address,
                'phone' => null,
            ],
        ]);
    }
}
