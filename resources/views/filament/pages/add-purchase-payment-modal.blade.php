@php
    $currency = \App\Models\Setting::currencyName();
    $accounts = $this->paymentAccountOptions();
    $fieldClass = 'block rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand dark:border-white/10 dark:bg-gray-900 dark:text-white';
    $inputClass = $fieldClass.' w-full';
    $numberClass = $fieldClass.' w-32 shrink-0 appearance-none [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none';
@endphp

<div
    class="fixed inset-0 z-50 flex items-center justify-center px-4 py-8"
    x-cloak
    x-show="$wire.showPaymentModal"
    x-on:keydown.escape.window="$wire.closePaymentModal()"
    role="dialog"
    aria-modal="true"
    aria-labelledby="add-purchase-payment-title"
>
    <div
        class="absolute inset-0 bg-gray-950/50"
        x-show="$wire.showPaymentModal"
        x-transition.opacity
        wire:click="closePaymentModal"
    ></div>

    <div
        class="relative z-10 w-full max-w-3xl rounded-lg bg-white shadow-xl dark:bg-gray-900"
        x-show="$wire.showPaymentModal"
        x-transition
        wire:click.stop
        x-data="{
            rows: $wire.$entangle('payment_rows', false),
            walletAmount: $wire.$entangle('wallet_pay_amount', false),
            useWallet: $wire.$entangle('use_supplier_wallet', false),
            saving: false,
            init() {
                this.$watch('useWallet', (use) => {
                    if (! use) {
                        this.walletAmount = ''
                    }
                })
            },
            payable() {
                return Math.round((parseFloat($wire.payment_total_payable) || 0) * 100) / 100
            },
            advance() {
                return Math.round((parseFloat($wire.supplier_advance) || 0) * 100) / 100
            },
            cashPaid() {
                return this.rows.reduce((sum, row) => sum + Math.max(0, parseFloat(row.amount) || 0), 0)
            },
            walletPaid() {
                if (! this.useWallet) {
                    return 0
                }

                return Math.max(0, parseFloat(this.walletAmount) || 0)
            },
            due() {
                const total = this.payable()
                const paid = Math.round((this.cashPaid() + this.walletPaid()) * 100) / 100

                return Math.round((total - Math.min(total, paid)) * 100) / 100
            },
            payFull() {
                const accountId = this.rows[0]?.account_id ?? ''
                this.useWallet = false
                this.walletAmount = ''
                this.rows = [{ account_id: accountId, amount: this.payable().toFixed(2) }]
            },
            fillDue(index) {
                let other = 0

                this.rows.forEach((row, rowIndex) => {
                    if (rowIndex === index) {
                        return
                    }

                    other += Math.max(0, parseFloat(row.amount) || 0)
                })

                const remaining = Math.max(0, Math.round((this.payable() - other - this.walletPaid()) * 100) / 100)
                this.rows[index].amount = remaining.toFixed(2)
            },
            applyAdvance() {
                const room = Math.max(0, Math.round((this.payable() - this.cashPaid()) * 100) / 100)
                const amount = Math.min(this.advance(), room)
                this.walletAmount = amount > 0 ? amount.toFixed(2) : ''
            },
            addRow() {
                this.rows.push({ account_id: '', amount: '' })
            },
            clampAmount(value) {
                if (value === '' || value === null) {
                    return ''
                }

                const amount = parseFloat(String(value))

                if (! Number.isFinite(amount) || amount < 0 || amount > 9999999999.99) {
                    return ''
                }

                return amount.toFixed(2)
            },
            removeRow(index) {
                if (this.rows.length < 2) {
                    return
                }

                this.rows.splice(index, 1)
            },
            savePurchase() {
                if (this.saving) {
                    return
                }

                this.saving = true

                $wire.submitPurchase(
                    this.rows.map((row) => ({
                        account_id: row.account_id ?? '',
                        amount: String(row.amount ?? ''),
                    })),
                    this.useWallet ? String(this.walletAmount ?? '') : '',
                    Boolean(this.useWallet),
                ).finally(() => {
                    this.saving = false
                })
            },
        }"
    >
        <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-white/10">
            <h2
                id="add-purchase-payment-title"
                class="text-lg font-semibold text-gray-950 dark:text-white"
            >
                {{ __('Payment') }}
            </h2>
            <button
                type="button"
                class="rounded-md p-1 text-gray-500 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-white/10 dark:hover:text-white"
                wire:click="closePaymentModal"
                aria-label="{{ __('Close') }}"
            >
                <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="space-y-6 px-6 py-5">
            <div class="overflow-hidden rounded-md border border-gray-200 dark:border-white/10">
                <div class="grid grid-cols-2 border-b border-gray-200 text-sm dark:border-white/10">
                    <div class="flex items-center justify-between border-r border-gray-200 px-4 py-3 dark:border-white/10">
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ __('Paying Items:') }}</span>
                        <span class="text-gray-600 dark:text-gray-300">({{ $this->paymentSummary()['paying_items'] }})</span>
                    </div>
                    <div class="flex items-center justify-between px-4 py-3">
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ __('Total Payable:') }}</span>
                        <span class="text-gray-600 dark:text-gray-300">
                            ({{ number_format($this->paymentSummary()['total_payable'], 2, '.', '') }} {{ $currency }})
                        </span>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                    <span class="font-semibold text-gray-700 dark:text-gray-200">{{ __('Still to pay') }}</span>
                    <div class="flex items-center gap-3">
                        <span
                            class="text-base font-semibold text-gray-950 tabular-nums dark:text-white"
                            x-text="due().toFixed(2) + ' ' + @js($currency)"
                        >
                            {{ number_format($this->paymentDueAmount(), 2, '.', '') }} {{ $currency }}
                        </span>
                        <button
                            type="button"
                            class="rounded-md bg-amber-500 px-3 py-1.5 text-xs font-bold uppercase tracking-wide text-white transition hover:bg-amber-600"
                            x-on:click="payFull()"
                        >
                            {{ __('Pay full bill') }}
                        </button>
                    </div>
                </div>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-semibold text-gray-700 dark:text-gray-200" for="payment_note">
                    {{ __('Note') }}
                </label>
                <textarea
                    id="payment_note"
                    rows="3"
                    class="{{ $inputClass }} min-h-[5.5rem] resize-y"
                    maxlength="1000"
                    placeholder="{{ __('Enter Note (Optional)') }}"
                    wire:model="payment_note"
                ></textarea>
            </div>

            <div class="space-y-3">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">{{ __('Pay from accounts') }}</p>

                <template x-for="(row, index) in rows" :key="index">
                    <div class="flex items-center gap-2">
                        <select
                            class="{{ $fieldClass }} min-w-0 flex-1"
                            x-model="row.account_id"
                        >
                            <option value="">{{ __('Select account') }}</option>
                            @foreach ($accounts as $accountId => $accountName)
                                <option value="{{ $accountId }}">{{ $accountName }}</option>
                            @endforeach
                        </select>
                        <input
                            type="number"
                            min="0"
                            max="9999999999.99"
                            step="0.01"
                            class="{{ $numberClass }}"
                            placeholder="0.00"
                            x-model="row.amount"
                            x-on:blur="row.amount = clampAmount(row.amount)"
                        />
                        <button
                            type="button"
                            class="shrink-0 rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-semibold whitespace-nowrap text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-white/5"
                            x-on:click="fillDue(index)"
                        >
                            {{ __('Fill due') }}
                        </button>
                        <button
                            type="button"
                            class="shrink-0 rounded-md border border-red-200 bg-white px-3 py-2 text-sm font-semibold whitespace-nowrap text-red-600 hover:bg-red-50 dark:border-red-400/30 dark:bg-gray-900 dark:hover:bg-red-500/10"
                            x-cloak
                            x-show="rows.length > 1"
                            x-on:click="removeRow(index)"
                        >
                            {{ __('Delete') }}
                        </button>
                    </div>
                </template>

                @if (count($accounts) > 1)
                    <button
                        type="button"
                        class="text-sm font-semibold text-brand-ink hover:text-brand-ink-hover"
                        x-on:click="addRow()"
                    >
                        {{ __('Add another account') }}
                    </button>
                @endif
            </div>

            <div class="space-y-3" x-cloak x-show="advance() > 0">
                <div>
                    <label class="flex items-center gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                        <input
                            type="checkbox"
                            class="size-4 rounded border-gray-300 text-brand-ink focus:ring-brand"
                            x-model="useWallet"
                        />
                        {{ __('Supplier wallet') }}
                    </label>

                    <div x-cloak x-show="useWallet">
                        <p class="mt-1.5 pl-6 text-sm text-gray-600 dark:text-gray-300">
                            {{ __('Available advance') }}: <span x-text="advance().toFixed(2)"></span> {{ $currency }}
                        </p>

                        <div class="mt-2 flex items-center gap-2 pl-6">
                            <input
                                id="wallet_pay_amount"
                                type="number"
                                min="0"
                                max="9999999999.99"
                                step="0.01"
                                class="{{ $numberClass }}"
                                placeholder="0.00"
                                x-model="walletAmount"
                                x-on:blur="walletAmount = clampAmount(walletAmount)"
                            />
                            <button
                                type="button"
                                class="shrink-0 rounded-md bg-emerald-600 px-3 py-2 text-sm font-semibold whitespace-nowrap text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-40"
                                x-on:click="applyAdvance()"
                                x-bind:disabled="advance() <= 0"
                            >
                                {{ __('Use advance') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-gray-200 px-6 py-4 sm:flex-row sm:justify-end dark:border-white/10">
            <button
                type="button"
                class="inline-flex justify-center rounded-md border border-gray-300 bg-gray-100 px-5 py-2 text-sm font-semibold uppercase tracking-wide text-gray-700 transition hover:bg-gray-200 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                wire:click="closePaymentModal"
            >
                {{ __('Cancel') }}
            </button>
            <button
                type="button"
                class="inline-flex items-center justify-center gap-2 rounded-md bg-brand px-5 py-2 text-sm font-semibold uppercase tracking-wide text-white shadow-sm transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-60"
                x-on:click="savePurchase()"
                x-bind:disabled="saving"
            >
                <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                </svg>
                {{ __('Purchase') }}
            </button>
        </div>
    </div>
</div>