<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Chalan {{ $invoiceNumber }}</title>
        @include('partials.favicon')
        @fonts
        @vite(['resources/css/app.css'])
        <style>
            @page {
                size: 80mm auto;
                margin: 2.5mm;
            }
            @media print {
                html, body {
                    width: 80mm;
                }
            }
        </style>
    </head>
    <body class="bg-[#e8e6e2] text-stone-900 antialiased print:bg-white">
        <article class="mx-auto mb-8 w-[80mm] bg-white px-4 py-5 text-[11.5px] leading-[1.35] shadow-[0_16px_40px_-28px_rgba(28,25,23,0.5)] print:mb-0 print:px-3 print:py-4 print:shadow-none">
            <header class="text-center">
                @if ($showLogo)
                    <img src="{{ $logoUrl }}" alt="{{ $companyName }}" class="mx-auto h-14 w-auto max-w-[56mm] object-contain">
                @endif
                @if ($showName)
                    <h1 class="{{ $showLogo ? 'mt-2.5' : '' }} text-[15px] font-semibold tracking-tight text-stone-900">
                        {{ $companyName }}
                    </h1>
                @endif
                <div class="mt-2 space-y-0.5 text-[10px] leading-snug text-stone-600">
                    @if (filled($address))
                        <p class="whitespace-pre-line">{{ $address }}</p>
                    @endif
                    @if (filled($phone) || filled($email))
                        <p>
                            @if (filled($phone))
                                <span>{{ $phone }}</span>
                            @endif
                            @if (filled($phone) && filled($email))
                                <span class="text-stone-400"> · </span>
                            @endif
                            @if (filled($email))
                                <span>{{ $email }}</span>
                            @endif
                        </p>
                    @endif
                </div>
            </header>

            <div class="mt-4 flex items-center gap-2">
                <div class="h-px flex-1 bg-stone-900"></div>
                <p class="shrink-0 text-[10px] font-semibold tracking-[0.2em] text-stone-800 uppercase">{{ __('Chalan') }}</p>
                <div class="h-px flex-1 bg-stone-900"></div>
            </div>

            <div class="mt-3 rounded border border-stone-300 bg-stone-50 px-2.5 py-2">
                <div class="grid grid-cols-2 gap-x-2 gap-y-1.5 text-[10.5px]">
                    <div>
                        <p class="text-[9px] font-medium tracking-wide text-stone-500 uppercase">{{ __('Bill no') }}</p>
                        <p class="font-semibold tabular-nums">{{ $invoiceNumber }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[9px] font-medium tracking-wide text-stone-500 uppercase">{{ __('Date') }}</p>
                        <p class="font-medium">{{ $invoiceDate }}</p>
                    </div>
                </div>
            </div>

            <div class="mt-3 block w-full text-left">
                <p class="text-[9px] font-medium tracking-wide text-stone-500 uppercase">{{ __('Customer') }}</p>
                <p class="mt-0.5 font-semibold text-stone-900">{{ $customer['name'] }}</p>
                @if (filled($customer['address'] ?? null))
                    <p class="mt-0.5 text-[10px] text-stone-600">{{ $customer['address'] }}</p>
                @endif
                @if (filled($customer['phone'] ?? null))
                    <p class="mt-0.5 text-[10px] tabular-nums text-stone-600">{{ $customer['phone'] }}</p>
                @endif
            </div>

            <table class="mt-4 w-full border-collapse text-[10.5px]">
                <thead>
                    <tr class="border-y border-stone-900 text-[9px] font-semibold tracking-wide text-stone-600 uppercase">
                        <th class="w-7 py-1.5 text-left font-semibold">#</th>
                        <th class="py-1.5 text-left font-semibold">{{ __('Product') }}</th>
                        <th class="w-[22mm] py-1.5 text-right font-semibold">{{ __('Qty') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lines as $line)
                        <tr class="border-b border-stone-200">
                            <td class="py-2 pr-1 tabular-nums text-stone-500">{{ $loop->iteration }}</td>
                            <td class="py-2 pr-1 font-medium text-stone-900">
                                {{ $line['item'] }}
                                @include('partials.invoice-imeis')
                            </td>
                            <td class="py-2 text-right">{{ $line['qty'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-6 grid grid-cols-2 gap-3 text-[9px] text-stone-700">
                <div class="border-t border-stone-500 pt-1.5">{{ __('Received by') }}</div>
                <div class="border-t border-stone-500 pt-1.5 text-right">{{ __('Authorized Signature') }}</div>
            </div>
        </article>

        <div class="mx-auto mb-12 w-[80mm] max-w-full space-y-3 px-1 print:hidden">
            <button
                type="button"
                onclick="window.print()"
                class="flex w-full items-center justify-center gap-2 rounded-md border border-stone-300 bg-stone-100 px-4 py-3 text-sm font-semibold text-stone-900 shadow-sm transition hover:border-stone-400 hover:bg-stone-200"
            >
                <svg class="size-5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096 17.52 4.171M6.34 18 5.106 9.75c0-.828.672-1.5 1.5-1.5h11.788c.828 0 1.5.672 1.5 1.5L18.66 18M6.34 18h11.32M9 6h6v3H9V6Z" />
                </svg>
                {{ __('Print') }}
            </button>
            <a
                href="{{ $invoiceUrl }}"
                class="flex items-center justify-center rounded-md border border-stone-900 bg-white px-3 py-3 text-sm font-semibold text-stone-900 shadow-sm transition hover:bg-stone-50"
            >
                {{ __('Invoice') }}
            </a>
            <a
                href="{{ $salesUrl }}"
                class="flex items-center justify-center rounded-md border border-stone-900 bg-stone-900 px-3 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-stone-800"
            >
                {{ __('Sales List') }}
            </a>
        </div>
    </body>
</html>
