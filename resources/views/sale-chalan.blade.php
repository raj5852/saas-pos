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
                size: A4;
                margin: 0;
            }
        </style>
    </head>
    <body class="bg-[#eceae6] px-3 text-[#1c1917] antialiased sm:px-0 print:bg-white print:px-0">
        <article class="mx-auto mb-6 flex w-full max-w-[210mm] flex-col bg-white px-4 py-6 text-[13px] shadow-[0_18px_40px_-28px_rgba(28,25,23,0.55)] sm:mb-10 sm:min-h-[297mm] sm:px-10 sm:py-9 print:mb-0 print:min-h-[297mm] print:w-[210mm] print:max-w-none print:px-10 print:py-9 print:shadow-none">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between sm:gap-8 print:flex-row print:items-start print:justify-between print:gap-8">
                <div class="min-w-0">
                    @if ($showLogo)
                        <img src="{{ $logoUrl }}" alt="{{ $companyName }}" class="h-16 w-auto max-w-[220px] object-contain object-left">
                    @endif
                    @if ($showName)
                        <h1 class="{{ $showLogo ? 'mt-3' : '' }} text-2xl leading-none font-semibold tracking-tight">
                            {{ $companyName }}
                        </h1>
                    @endif
                </div>
                <div class="max-w-none text-left leading-6 text-stone-800 sm:max-w-[85mm] sm:text-right print:max-w-[85mm] print:text-right">
                    @if (filled($address))
                        <p class="whitespace-pre-line"><span class="text-stone-500">{{ __('Address:') }}</span> {{ $address }}</p>
                    @endif
                    @if (filled($phone))
                        <p><span class="text-stone-500">{{ __('Phone:') }}</span> {{ $phone }}</p>
                    @endif
                    @if (filled($email))
                        <p><span class="text-stone-500">{{ __('Email:') }}</span> {{ $email }}</p>
                    @endif
                </div>
            </header>

            <div class="mt-6 flex items-center gap-3">
                <div class="h-px flex-1 bg-stone-300"></div>
                <p class="shrink-0 text-xs font-semibold tracking-[0.22em] text-stone-700 uppercase">{{ __('Chalan') }}</p>
                <div class="h-px flex-1 bg-stone-300"></div>
            </div>

            <table class="mt-4 w-full border-collapse border border-stone-400">
                <tbody>
                    <tr>
                        <td class="w-1/2 border border-stone-400 px-3 py-2">
                            <span class="text-stone-500">{{ __('Bill No:') }}</span>
                            <span class="font-medium tabular-nums">{{ $invoiceNumber }}</span>
                        </td>
                        <td class="border border-stone-400 px-3 py-2">
                            <span class="text-stone-500">{{ __('Date:') }}</span>
                            <span class="font-medium">{{ $invoiceDate }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2" class="border border-stone-400 px-3 py-2">
                            <span class="text-stone-500">{{ __('Client Name:') }}</span>
                            <span class="font-medium">{{ $customer['name'] }}</span>
                        </td>
                    </tr>
                    @if (filled($customer['address'] ?? null))
                        <tr>
                            <td colspan="2" class="border border-stone-400 px-3 py-2">
                                <span class="text-stone-500">{{ __('Address:') }}</span>
                                {{ $customer['address'] }}
                            </td>
                        </tr>
                    @endif
                    @if (filled($customer['phone'] ?? null))
                        <tr>
                            <td colspan="2" class="border border-stone-400 px-3 py-2">
                                <span class="text-stone-500">{{ __('Mobile:') }}</span>
                                {{ $customer['phone'] }}
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>

            <div class="mt-4 overflow-x-auto print:overflow-visible">
            <table class="w-full min-w-[28rem] border-collapse print:min-w-0">
                <thead>
                    <tr class="bg-stone-100 text-stone-600">
                        <th class="w-12 border border-stone-400 px-2 py-2 text-center font-medium">#</th>
                        <th class="border border-stone-400 px-3 py-2 text-left font-medium">{{ __('Product') }}</th>
                        <th class="w-40 border border-stone-400 px-3 py-2 text-center font-medium">{{ __('Quantity') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lines as $line)
                        <tr>
                            <td class="border border-stone-400 px-2 py-2 text-center tabular-nums">{{ $loop->iteration }}</td>
                            <td class="border border-stone-400 px-3 py-2">
                                {{ $line['item'] }}
                                @include('partials.invoice-imeis')
                            </td>
                            <td class="border border-stone-400 px-3 py-2 text-center">{{ $line['qty'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>

            <div class="mt-auto grid grid-cols-1 gap-10 pt-10 sm:grid-cols-2 sm:gap-16 sm:pt-16 print:grid-cols-2 print:gap-16 print:pt-16">
                <div>
                    <div class="w-full max-w-52 border-t border-stone-500 pt-2 sm:w-52 print:w-52">{{ __('Received by') }}</div>
                </div>
                <div class="text-left sm:text-right print:text-right">
                    <div class="w-full max-w-52 border-t border-stone-500 pt-2 sm:ml-auto sm:w-52 print:ml-auto print:w-52">{{ __('Authorized Signature') }}</div>
                </div>
            </div>
        </article>

        <div class="mx-auto mb-12 w-full max-w-[210mm] space-y-3 px-1 print:hidden">
            <button
                type="button"
                onclick="window.print()"
                class="flex w-full items-center justify-center gap-2 rounded-md border border-stone-300 bg-stone-100 px-4 py-3 text-[15px] font-semibold text-stone-900 shadow-sm transition hover:border-stone-400 hover:bg-stone-200"
            >
                <svg class="size-5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096 17.52 4.171M6.34 18 5.106 9.75c0-.828.672-1.5 1.5-1.5h11.788c.828 0 1.5.672 1.5 1.5L18.66 18M6.34 18h11.32M9 6h6v3H9V6Z" />
                </svg>
                {{ __('Print') }}
            </button>
            <div class="grid grid-cols-1 gap-3 min-[420px]:grid-cols-2">
                <a
                    href="{{ $invoiceUrl }}"
                    class="flex items-center justify-center gap-2 rounded-md border border-stone-900 bg-white px-4 py-3 text-[15px] font-semibold text-stone-900 shadow-sm transition hover:bg-stone-50"
                >
                    {{ __('Invoice') }}
                </a>
                <a
                    href="{{ $salesUrl }}"
                    class="flex items-center justify-center gap-2 rounded-md border border-stone-900 bg-stone-900 px-4 py-3 text-[15px] font-semibold text-white shadow-sm transition hover:bg-stone-800"
                >
                    {{ __('Sales List') }}
                </a>
            </div>
        </div>
    </body>
</html>
