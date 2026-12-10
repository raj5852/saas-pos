<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $locale = $request->session()->get('guest_locale', config('app.locale'));

        if (! in_array($locale, ['en', 'bn'], true)) {
            $locale = 'en';
        }

        app()->setLocale($locale);

        return view('home', [
            'locale' => $locale,
            'durations' => $this->durations(),
            'features' => $this->features(),
            'reasons' => $this->reasons(),
            'faqs' => $this->faqs(),
        ]);
    }

    /**
     * @return list<array{id: string, months: int, label: string, price: int, original: int, discount_label: ?string, savings: int, per_month: float, highlight: bool}>
     */
    private function durations(): array
    {
        $monthly = 290;

        return [
            [
                'id' => 'monthly',
                'months' => 1,
                'label' => __('1 Month'),
                'price' => $monthly,
                'original' => $monthly,
                'discount_label' => null,
                'savings' => 0,
                'per_month' => (float) $monthly,
                'highlight' => false,
            ],
            [
                'id' => 'six_months',
                'months' => 6,
                'label' => __('6 Months'),
                'price' => 1566,
                'original' => $monthly * 6,
                'discount_label' => __('10% off'),
                'savings' => ($monthly * 6) - 1566,
                'per_month' => round(1566 / 6, 2),
                'highlight' => false,
            ],
            [
                'id' => 'yearly',
                'months' => 12,
                'label' => __('12 Months'),
                'price' => 2610,
                'original' => $monthly * 12,
                'discount_label' => __('25% off'),
                'savings' => ($monthly * 12) - 2610,
                'per_month' => round(2610 / 12, 2),
                'highlight' => true,
            ],
        ];
    }

    /**
     * @return list<string>
     */
    private function features(): array
    {
        return [
            __('Unlimited Products'),
            __('Unlimited Sales'),
            __('Unlimited Customers'),
            __('Unlimited Suppliers'),
            __('Unlimited Staff Users'),
            __('Stock Management'),
            __('Sales Management'),
            __('Purchase Management'),
            __('Expense Management'),
            __('Payment Management'),
            __('Due Management'),
            __('Return Management'),
            __('Damage Management'),
            __('Customer Ledger'),
            __('Supplier Ledger'),
            __('Customer Reports'),
            __('Purchase Reports'),
            __('Bank Accounts Management'),
            __('Dynamic Unit Management'),
            __('Role & Permission Management'),
            __('Software Settings'),
            __('English & Bangla Language Support'),
        ];
    }

    /**
     * @return list<array{title: string, body: string}>
     */
    private function reasons(): array
    {
        return [
            [
                'title' => __('Built for retail & wholesale'),
                'body' => __('Track sales, purchases, stock, dues, and accounts in one place—without product or user limits.'),
            ],
            [
                'title' => __('Accurate inventory & FIFO costing'),
                'body' => __('Multi-unit stock, purchase batches, returns, and damage—aligned with how Bangladesh shops actually work.'),
            ],
            [
                'title' => __('Complete money picture'),
                'body' => __('Customer and supplier wallets, bank accounts, ledgers, and reports keep cash flow clear.'),
            ],
            [
                'title' => __('Your team, your rules'),
                'body' => __('Role-based access for staff, plus Bengali and English in the panel.'),
            ],
        ];
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    private function faqs(): array
    {
        return [
            [
                'question' => __('What is included in the subscription?'),
                'answer' => __('One plan—All-in-One POS with every feature listed on this page. There are no separate tiers or add-ons.'),
            ],
            [
                'question' => __('How do I choose monthly vs 6-month or yearly billing?'),
                'answer' => __('Pick the duration that fits you. Longer plans are prepaid for that period and include the discount shown. Your access is the same on every option.'),
            ],
            [
                'question' => __('What happens when my subscription ends?'),
                'answer' => __('Renew before the end date to keep using the panel without interruption. We will remind you before expiry.'),
            ],
            [
                'question' => __('Which payment methods do you accept?'),
                'answer' => __('We support common local payment options for subscription. Contact us during checkout if you need help with payment.'),
            ],
            [
                'question' => __('Can I cancel my subscription?'),
                'answer' => __('You can choose not to renew when your term ends. Prepaid periods are non-refundable, but your shop data stays yours—reach out before expiry if you need export help.'),
            ],
        ];
    }
}
