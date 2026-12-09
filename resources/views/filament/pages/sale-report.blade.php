@php
    $order = $this->order;
    $money = fn (float $amount): string => number_format($amount, 2);
    $saleDue = round((float) $order->due, 2);
    $hasDue = $saleDue > 0;
@endphp

<x-filament-panels::page>
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-col gap-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Invoice {{ $order->invoice_no }}</p>
                    <h2 class="text-2xl font-semibold tracking-tight text-gray-950 dark:text-white">{{ $order->customer?->name }}</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $order->date?->format('M j, Y') }}</p>
                </div>
                <a
                    href="{{ \App\Filament\Pages\Sales::getUrl() }}"
                    class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:text-gray-200 dark:hover:bg-white/5"
                >
                    {{ __('Sales') }}
                </a>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
                <div class="flex flex-col gap-1 rounded-lg bg-gray-50 px-4 py-3 dark:bg-white/5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Receivable') }}</p>
                    <p class="text-lg font-semibold tabular-nums text-gray-950 dark:text-white">{{ $money((float) $order->receivable) }}</p>
                </div>
                <div class="flex flex-col gap-1 rounded-lg bg-gray-50 px-4 py-3 dark:bg-white/5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Paid') }}</p>
                    <p class="text-lg font-semibold tabular-nums text-gray-950 dark:text-white">{{ $money((float) $order->paid) }}</p>
                </div>
                <div @class([
                    'flex flex-wrap items-center justify-between gap-3 rounded-lg px-4 py-3',
                    'bg-danger-50 dark:bg-danger-500/10' => $hasDue,
                    'bg-gray-50 dark:bg-white/5' => ! $hasDue,
                ])>
                    <div class="flex flex-col gap-1">
                        <p @class([
                            'text-xs font-medium uppercase tracking-wide',
                            'text-danger-700 dark:text-danger-300' => $hasDue,
                            'text-gray-500 dark:text-gray-400' => ! $hasDue,
                        ])>{{ __('Sale Due') }}</p>
                        <p @class([
                            'text-lg font-semibold tabular-nums',
                            'text-danger-700 dark:text-danger-300' => $hasDue,
                            'text-gray-950 dark:text-white' => ! $hasDue,
                        ])>{{ $money($saleDue) }}</p>
                    </div>
                    <button type="button" id="add-sale-payment" @disabled(! $hasDue) wire:click="openSalePayment" class="inline-flex items-center rounded-lg bg-primary-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500 disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-400 disabled:shadow-none dark:disabled:bg-white/10 dark:disabled:text-gray-500">
                        {{ __('Add payment') }}
                    </button>
                </div>
            </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="border-b border-gray-200 px-5 py-4 dark:border-white/10">
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Payment') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:bg-white/5 dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3 font-medium">{{ __('Date') }}</th>
                            <th class="px-5 py-3 text-right font-medium">{{ __('Amount') }}</th>
                            <th class="px-5 py-3 text-right font-medium">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->payments() as $payment)
                            <tr class="border-t border-gray-200 dark:border-white/10" wire:key="payment-{{ $payment['kind'] }}-{{ $payment['id'] }}">
                                <td class="px-5 py-3 text-gray-950 dark:text-white">{{ $payment['date'] }}</td>
                                <td class="px-5 py-3 text-right font-medium tabular-nums text-gray-950 dark:text-white">{{ $money($payment['amount']) }}</td>
                                <td class="px-5 py-3 text-right">
                                    <button
                                        type="button"
                                        wire:click="deletePayment('{{ $payment['kind'] }}', {{ $payment['id'] }})"
                                        wire:confirm="Delete this payment?"
                                        class="rounded-lg px-2 py-1 text-sm font-medium text-danger-600 hover:bg-danger-50 dark:text-danger-400 dark:hover:bg-danger-500/10"
                                    >
                                        {{ __('Delete') }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-6 text-center text-gray-500 dark:text-gray-400">{{ __('No payments') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if ($this->hasReturns())
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
                <div class="border-b border-gray-200 px-5 py-4 dark:border-white/10">
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Returns') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:bg-white/5 dark:text-gray-400">
                            <tr>
                                <th class="px-5 py-3 font-medium">{{ __('Product') }}</th>
                                <th class="px-5 py-3 font-medium">{{ __('Quantity') }}</th>
                                <th class="px-5 py-3 text-right font-medium">{{ __('Unit Price') }}</th>
                                <th class="px-5 py-3 text-right font-medium">{{ __('Subtotal') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->returnLines() as $line)
                                <tr class="border-t border-gray-200 dark:border-white/10">
                                    <td class="px-5 py-3 text-gray-950 dark:text-white">{{ $line['product'] }}</td>
                                    <td class="px-5 py-3 text-gray-950 dark:text-white">{{ $line['quantity'] }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-gray-950 dark:text-white">{{ $money($line['unit_price']) }}</td>
                                    <td class="px-5 py-3 text-right font-medium tabular-nums text-gray-950 dark:text-white">{{ $money($line['subtotal']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>

    @include('filament.pages.sale-due-payment-modal')
</x-filament-panels::page>
