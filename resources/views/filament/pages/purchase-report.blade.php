@php
    $purchase = $this->purchase;
    $money = fn (float $amount): string => number_format($amount, 2);
    $due = round((float) $purchase->due, 2);
    $hasDue = $due > 0;
@endphp

<x-filament-panels::page>
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-col gap-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="flex flex-col gap-1">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Bill {{ $purchase->bill_no }}</p>
                        <h2 class="text-2xl font-semibold tracking-tight text-gray-950 dark:text-white">{{ $purchase->supplier?->name }}</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $purchase->date?->format('M j, Y') }}</p>
                    </div>
                    <a
                        href="{{ \App\Filament\Pages\ManagePurchases::getUrl() }}"
                        class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:text-gray-200 dark:hover:bg-white/5"
                    >
                        {{ __('Manage Purchases') }}
                    </a>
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
                        ])>{{ __('Purchase Due') }}</p>
                        <p @class([
                            'text-lg font-semibold tabular-nums',
                            'text-danger-700 dark:text-danger-300' => $hasDue,
                            'text-gray-950 dark:text-white' => ! $hasDue,
                        ])>{{ $money($due) }}</p>
                    </div>
                    <button type="button" id="add-purchase-payment" @disabled(! $hasDue) wire:click="openPurchasePayment" class="inline-flex items-center rounded-lg bg-primary-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500 disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-400 disabled:shadow-none dark:disabled:bg-white/10 dark:disabled:text-gray-500">
                        {{ __('Add payment') }}
                    </button>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="border-b border-gray-200 px-5 py-4 dark:border-white/10">
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Payments') }}</h2>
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
                                        wire:click="openDeletePayment('{{ $payment['kind'] }}', {{ $payment['id'] }})"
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
    </div>

    <div
        class="fixed inset-0 z-50 flex items-center justify-center px-4 py-8"
        x-cloak
        x-show="$wire.showDeletePaymentModal"
        x-on:keydown.escape.window="$wire.closeDeletePaymentModal()"
        role="dialog"
        aria-modal="true"
        aria-labelledby="delete-purchase-payment-title"
    >
        <div
            class="absolute inset-0 bg-gray-950/50"
            x-show="$wire.showDeletePaymentModal"
            x-transition.opacity
            wire:click="closeDeletePaymentModal"
        ></div>

        <div
            id="delete-purchase-payment"
            class="relative z-10 w-full max-w-md rounded-lg bg-white shadow-xl dark:bg-gray-900"
            x-show="$wire.showDeletePaymentModal"
            x-transition
            wire:click.stop
        >
            <div class="border-b border-gray-200 px-6 py-4 dark:border-white/10">
                <h2 id="delete-purchase-payment-title" class="text-lg font-semibold text-gray-950 dark:text-white">
                    {{ __('Delete this payment?') }}
                </h2>
            </div>

            <div class="space-y-2 px-6 py-5 text-sm text-gray-700 dark:text-gray-200">
                @if ($this->delete_payment_kind === 'wallet')
                    <p>
                        <span class="font-semibold tabular-nums text-gray-950 dark:text-white">{{ number_format($this->delete_payment_amount, 2) }}</span>
                        {{ __('will go back to the supplier wallet.') }}
                    </p>
                @else
                    <p>
                        <span class="font-semibold tabular-nums text-gray-950 dark:text-white">{{ number_format($this->delete_payment_amount, 2) }}</span>
                        {{ __('will be added to') }}
                        <span class="font-semibold text-gray-950 dark:text-white">{{ $this->delete_payment_destination }}</span>.
                    </p>
                @endif
                <p>{{ __('Purchase due will increase by the same amount.') }}</p>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-gray-200 px-6 py-4 sm:flex-row sm:justify-end dark:border-white/10">
                <button
                    type="button"
                    class="inline-flex justify-center rounded-md border border-gray-300 bg-gray-100 px-5 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-200 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                    wire:click="closeDeletePaymentModal"
                >
                    {{ __('Cancel') }}
                </button>
                <button
                    type="button"
                    id="confirm-delete-purchase-payment"
                    class="inline-flex justify-center rounded-md bg-danger-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-danger-500"
                    wire:click="confirmDeletePayment"
                >
                    {{ __('Delete payment') }}
                </button>
            </div>
        </div>
    </div>

    @include('filament.pages.manage-purchase-payment-modal')
</x-filament-panels::page>
