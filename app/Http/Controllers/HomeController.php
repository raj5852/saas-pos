<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const WHATSAPP_NUMBER = '8801316288272';

    public function __invoke(Request $request): View
    {
        $locale = $request->session()->get('guest_locale', config('app.locale'));

        if (! in_array($locale, ['en', 'bn'], true)) {
            $locale = 'en';
        }

        app()->setLocale($locale);

        $durations = $this->durations();
        $faqs = $this->faqs();

        return view('home', [
            'durations' => $durations,
            'features' => $this->features(),
            'reasons' => $this->reasons(),
            'faqs' => $faqs,
            'subscribeUrl' => $this->whatsappUrl(__('Hello, I want to subscribe.')),
            'whatsappNumber' => '+'.self::WHATSAPP_NUMBER,
            'seoTitle' => config('app.name').' — '.__('POS software for shops in Bangladesh'),
            'metaDescription' => __('POS software for shops in Bangladesh. Sales, stock, purchases, dues, IMEI, and reports. Up to 5,000 products. One plan, no per-seat fees.'),
            'canonical' => route('home'),
            'jsonLd' => $this->jsonLd($durations, $faqs),
        ]);
    }

    private function whatsappUrl(string $message): string
    {
        return 'https://wa.me/'.self::WHATSAPP_NUMBER.'?text='.rawurlencode($message);
    }

    /**
     * @return list<array{id: string, months: int, label: string, price: int, original: int, discount_label: ?string, savings: int, per_month: float, highlight: bool, whatsapp: string}>
     */
    private function durations(): array
    {
        $monthly = 290;

        $plans = [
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

        foreach ($plans as $index => $plan) {
            $plans[$index]['whatsapp'] = $this->whatsappUrl(__('Hello, I want the :plan subscription.', [
                'plan' => $plan['label'],
            ]));
        }

        return $plans;
    }

    /**
     * @return list<string>
     */
    private function features(): array
    {
        return [
            __('Up to 5,000 products'),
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
            __('IMEI / Serial number Management'),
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
                'body' => __('Track sales, purchases, stock, dues, and accounts in one place—up to 5,000 products with no per-seat fees.'),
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
                'answer' => __('Pick the duration that fits you, then message us on WhatsApp to pay. Longer plans include the discount shown. Your access is the same on every option.'),
            ],
            [
                'question' => __('What happens when my subscription ends?'),
                'answer' => __('Renew on WhatsApp before the end date to keep the shop panel open. After that date the panel stays closed until you renew.'),
            ],
            [
                'question' => __('How do I pay for a subscription?'),
                'answer' => __('There is no online payment on this website yet. Message us on WhatsApp and we collect the fee there. Online payment may be added later.'),
            ],
            [
                'question' => __('Can I cancel my subscription?'),
                'answer' => __('Yes. You can cancel at any time. Money already paid is not refunded.'),
            ],
        ];
    }

    /**
     * @param  list<array{id: string, months: int, label: string, price: int, original: int, discount_label: ?string, savings: int, per_month: float, highlight: bool, whatsapp: string}>  $durations
     * @param  list<array{question: string, answer: string}>  $faqs
     * @return array<string, mixed>
     */
    private function jsonLd(array $durations, array $faqs): array
    {
        $prices = array_column($durations, 'price');

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    'name' => 'ESolution Bd',
                    'url' => 'https://esolutionbangla.com/',
                    'brand' => [
                        '@type' => 'Brand',
                        'name' => config('app.name'),
                    ],
                ],
                [
                    '@type' => 'SoftwareApplication',
                    'name' => config('app.name'),
                    'applicationCategory' => 'BusinessApplication',
                    'operatingSystem' => 'Web',
                    'description' => __('POS software for shops in Bangladesh. Sales, stock, purchases, dues, IMEI, and reports. Up to 5,000 products. One plan, no per-seat fees.'),
                    'offers' => [
                        '@type' => 'AggregateOffer',
                        'priceCurrency' => 'BDT',
                        'lowPrice' => (string) min($prices),
                        'highPrice' => (string) max($prices),
                        'offerCount' => count($durations),
                    ],
                    'publisher' => [
                        '@type' => 'Organization',
                        'name' => 'ESolution Bd',
                        'url' => 'https://esolutionbangla.com/',
                    ],
                ],
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => array_map(fn (array $faq): array => [
                        '@type' => 'Question',
                        'name' => $faq['question'],
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => $faq['answer'],
                        ],
                    ], $faqs),
                ],
            ],
        ];
    }
}
