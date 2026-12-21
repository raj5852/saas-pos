<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceDesign;
use App\Enums\InvoiceLogoType;
use App\Filament\Pages\Sales;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;

class SaleChalanController extends Controller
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

        $lines = $order->details
            ->map(fn (OrderDetail $detail): array => [
                'item' => $detail->product?->product_name ?? __('Item'),
                'qty' => $detail->qty_in_text,
                'imeis' => $detail->imeis
                    ->where('is_sold', true)
                    ->pluck('imei')
                    ->values()
                    ->all(),
            ])
            ->all();

        $design = $setting->invoice_design ?? InvoiceDesign::A4;

        return view($design->chalanView(), [
            'companyName' => $setting->company_name ?: 'Company name',
            'email' => $setting->email,
            'phone' => $setting->phone,
            'address' => $setting->address,
            'logoUrl' => $logoUrl,
            'showLogo' => $showLogo,
            'showName' => $showName,
            'lines' => $lines,
            'invoiceNumber' => (string) $order->invoice_no,
            'invoiceDate' => $order->date?->format('d M Y') ?? '',
            'invoiceUrl' => route('sale-invoice.show', $order),
            'salesUrl' => Sales::getUrl(),
            'customer' => [
                'name' => $order->customer?->name ?? '',
                'address' => $order->customer?->address,
                'phone' => $order->customer?->phone,
            ],
        ]);
    }
}
