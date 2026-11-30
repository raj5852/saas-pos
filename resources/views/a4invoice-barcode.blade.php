@php
    $money = fn (float $amount): string => number_format($amount, 2).' '.$currency;

    $code39 = [
        '0' => 'nnnwwnwnn',
        '1' => 'wnnwnnnnw',
        '2' => 'nnwwnnnnw',
        '3' => 'wnwwnnnnn',
        '4' => 'nnnwwnnnw',
        '5' => 'wnnwwnnnn',
        '6' => 'nnwwwnnnn',
        '7' => 'nnnwnnwnw',
        '8' => 'wnnwnnwnn',
        '9' => 'nnwwnnwnn',
        '*' => 'nwnnwnwnn',
    ];

    $payload = '*'.preg_replace('/\D/', '', (string) $invoiceNumber).'*';
    $narrow = 1.2;
    $wide = 3.1;
    $cursor = 0;
    $bars = [];

    foreach (str_split($payload) as $index => $character) {
        $pattern = $code39[$character] ?? $code39['0'];

        foreach (str_split($pattern) as $bit => $width) {
            $barWidth = $width === 'w' ? $wide : $narrow;

            if ($bit % 2 === 0) {
                $bars[] = [$cursor, $barWidth];
            }

            $cursor += $barWidth;
        }

        if ($index < strlen($payload) - 1) {
            $cursor += $narrow;
        }
    }
@endphp
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Invoice {{ $invoiceNumber }}</title>
        @fonts
        @vite(['resources/css/app.css'])
        <style>
            @page {
                size: A4;
                margin: 0;
            }
        </style>
    </head>
    <body class="bg-[#eceae6] text-[#1c1917] antialiased print:bg-white">
        <p class="mx-auto w-[210mm] px-1 py-5 text-sm text-stone-600 print:hidden">
            Sample items for the layout. Company details come from Settings.
        </p>

        <article class="mx-auto mb-10 flex min-h-[297mm] w-[210mm] flex-col bg-white px-10 py-8 text-[13px] shadow-[0_18px_40px_-28px_rgba(28,25,23,0.55)] print:mb-0 print:shadow-none">
            <header class="flex items-start justify-between gap-10">
                <div class="min-w-0">
                    @if ($showLogo)
                        <img src="{{ $logoUrl }}" alt="{{ $companyName }}" class="h-16 w-auto max-w-[220px] object-contain object-left">
                    @endif
                    @if ($showName)
                        <h1 class="{{ $showLogo ? 'mt-3' : '' }} text-xl leading-tight font-bold tracking-tight">
                            {{ $companyName }}
                        </h1>
                    @endif
                    <div class="{{ $showLogo || $showName ? 'mt-3' : '' }} space-y-0.5 leading-6 text-stone-800">
                        @if (filled($address))
                            <p class="whitespace-pre-line"><span class="text-stone-500">Address:</span> {{ $address }}</p>
                        @endif
                        @if (filled($phone))
                            <p><span class="text-stone-500">Phone:</span> {{ $phone }}</p>
                        @endif
                        @if (filled($email))
                            <p><span class="text-stone-500">Email:</span> {{ $email }}</p>
                        @endif
                    </div>
                </div>

                <div class="shrink-0 text-right">
                    <p class="text-4xl leading-none font-bold tracking-wide text-[#d01212]">INVOICE</p>
                    <svg
                        viewBox="0 0 {{ $cursor }} 46"
                        class="mt-3 ml-auto h-12 w-44"
                        role="img"
                        aria-label="Barcode for invoice {{ $invoiceNumber }}"
                    >
                        @foreach ($bars as [$barX, $barWidth])
                            <rect x="{{ $barX }}" y="0" width="{{ $barWidth }}" height="46" fill="#1c1917" />
                        @endforeach
                    </svg>
                    <p class="mt-1 font-medium tabular-nums">#{{ $invoiceNumber }}</p>
                    <p class="text-stone-700">Date: {{ $invoiceDate }}</p>
                </div>
            </header>

            <div class="mt-5 border-t-2 border-stone-800"></div>

            <section class="mt-5 space-y-2.5 leading-7">
                <p><span class="text-stone-500">Name:</span> <span class="font-medium">{{ $customer['name'] }}</span></p>
                <p><span class="text-stone-500">Address:</span> {{ $customer['address'] }}</p>
                <p><span class="text-stone-500">Number:</span> {{ $customer['phone'] }}</p>
            </section>

            <table class="mt-6 w-full border-collapse">
                <thead>
                    <tr class="bg-[#16324f] text-white">
                        <th class="border border-[#16324f] px-3 py-2.5 text-left font-medium">Description</th>
                        <th class="w-24 border border-[#16324f] px-3 py-2.5 text-center font-medium">Qty</th>
                        <th class="w-36 border border-[#16324f] px-3 py-2.5 text-right font-medium">Price</th>
                        <th class="w-36 border border-[#16324f] px-3 py-2.5 text-right font-medium">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lines as $line)
                        <tr>
                            <td class="border border-stone-300 px-3 py-2">{{ $line['item'] }}</td>
                            <td class="border border-stone-300 px-3 py-2 text-center">{{ $line['qty'] }} {{ $line['unit'] }}</td>
                            <td class="border border-stone-300 px-3 py-2 text-right tabular-nums">{{ $money($line['rate']) }}</td>
                            <td class="border border-stone-300 px-3 py-2 text-right tabular-nums">{{ $money($line['amount']) }}</td>
                        </tr>
                    @endforeach
                    @foreach ([
                        'Total' => $subtotal,
                        'Discount' => $discount,
                        'Grand Total' => $total,
                        'Total Paid' => $paid,
                        'Previous Returned' => $previousReturned,
                        'Total Due' => $due,
                    ] as $label => $amount)
                        <tr>
                            <td colspan="2" class="border-0"></td>
                            <td @class([
                                'border border-stone-300 px-3 py-1.5 text-right',
                                'font-semibold' => $label === 'Total Due',
                            ])>{{ $label }}:</td>
                            <td @class([
                                'border border-stone-300 px-3 py-1.5 text-right tabular-nums',
                                'font-semibold' => $label === 'Total Due',
                            ])>{{ $money($amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p class="mt-6">
                <span class="font-medium">Note:</span>
                {{ $note }}
            </p>

            <div class="mt-16 grid grid-cols-2 gap-16">
                <div class="w-52 border-t border-stone-500 pt-2">Customer's Signature</div>
                <div class="ml-auto w-52 border-t border-stone-500 pt-2 text-left">Authorized Signature</div>
            </div>

            <button
                type="button"
                onclick="window.print()"
                class="mt-auto flex w-full items-center justify-center gap-2 bg-stone-200 py-3 text-sm text-stone-600 print:hidden"
            >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 14h12v7H6z" />
                </svg>
                Print
            </button>
        </article>
    </body>
</html>
