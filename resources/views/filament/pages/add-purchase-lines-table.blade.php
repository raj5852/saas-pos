@php
    $currency = \App\Models\Setting::currencyName();
    $headerCellClass = 'border-r border-white/25 px-3 py-2.5 text-center font-medium last:border-r-0';
    $lineInputClass = 'block w-full min-w-0 rounded-md border border-gray-300 bg-white px-2 py-1.5 text-sm text-gray-900 shadow-sm focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand dark:border-white/10 dark:bg-gray-900 dark:text-white';
@endphp

<div
    class="fi-section fi-section-not-contained rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
>
    <div class="fi-section-content-ctn">
        <div class="fi-section-content p-4 sm:p-6">
            <div class="grid grid-cols-1 gap-6">
                {{ $getChildSchema() }}

                <div
                    class="overflow-hidden rounded-md ring-1 ring-gray-200 dark:ring-white/10"
                    x-data="{
                        lines: $wire.$entangle('lines', false),
                        imeiDraft: {},
                        imeiError: {},
                        imeiMessages: {
                            tooLong: @js(__('IMEI must be 20 digits or fewer')),
                            duplicate: @js(__('This IMEI is already added')),
                            max: @js(__('A line can include at most 500 IMEIs')),
                        },
                        lineQuantityInSubUnits(line) {
                            const main = parseInt(String(line?.qty_main ?? 0), 10) || 0
                            const sub = parseInt(String(line?.qty_sub ?? 0), 10) || 0

                            if (line?.has_sub_unit) {
                                const factor = parseInt(String(line?.related_by_value ?? 1), 10) || 1

                                return (main * factor) + sub
                            }

                            return main
                        },
                        lineSubTotal(line) {
                            const rate = parseFloat(String(line?.rate ?? '')) || 0
                            const totalSub = this.lineQuantityInSubUnits(line)

                            if (line?.has_sub_unit) {
                                const factor = parseInt(String(line?.related_by_value ?? 1), 10) || 1

                                return ((rate * totalSub) / factor).toFixed(2)
                            }

                            return (rate * totalSub).toFixed(2)
                        },
                        grandTotalFormatted() {
                            if (! Array.isArray(this.lines) || this.lines.length === 0) {
                                return '0.00'
                            }

                            return this.lines
                                .reduce((sum, line) => sum + parseFloat(this.lineSubTotal(line)), 0)
                                .toFixed(2)
                        },
                        clampQuantity(value) {
                            const quantity = parseInt(String(value), 10)

                            if (! Number.isFinite(quantity) || quantity < 0 || quantity > 999999) {
                                return 0
                            }

                            return quantity
                        },
                        normalizeLine(index, sync = true) {
                            const line = this.lines[index]

                            if (! line) {
                                return
                            }

                            let rate = parseFloat(String(line.rate))

                            if (! Number.isFinite(rate) || rate < 0 || rate > 9999999999.99) {
                                rate = 0
                            }

                            line.rate = rate.toFixed(2)

                            if (line.has_imei) {
                                if (! Array.isArray(line.imeis)) {
                                    line.imeis = []
                                }

                                line.qty_main = line.imeis.length
                                line.qty_sub = 0
                            } else if (line.has_sub_unit) {
                                const factor = parseInt(String(line.related_by_value ?? 1), 10) || 1
                                let main = this.clampQuantity(line.qty_main)
                                let sub = this.clampQuantity(line.qty_sub)
                                let total = (main * factor) + sub

                                if (total > 999999) {
                                    total = 999999
                                }

                                line.qty_main = Math.floor(total / factor)
                                line.qty_sub = total % factor
                            } else {
                                line.qty_main = this.clampQuantity(line.qty_main)
                                line.qty_sub = 0
                            }

                            line.sub_total = this.lineSubTotal(line)

                            if (sync) {
                                $wire.syncLineTotals()
                            }
                        },
                        addImeis(index, raw) {
                            const line = this.lines[index]

                            if (! line?.has_imei) {
                                return
                            }

                            if (! Array.isArray(line.imeis)) {
                                line.imeis = []
                            }

                            const parts = String(raw ?? '').split(/[\s,]+/)
                            let error = ''

                            for (const part of parts) {
                                const digits = String(part).replace(/\D+/g, '')

                                if (digits === '') {
                                    continue
                                }

                                if (digits.length > 20) {
                                    error = this.imeiMessages.tooLong
                                    continue
                                }

                                if (line.imeis.includes(digits)) {
                                    error = this.imeiMessages.duplicate
                                    continue
                                }

                                if (line.imeis.length >= 500) {
                                    error = this.imeiMessages.max
                                    break
                                }

                                line.imeis.push(digits)
                            }

                            this.imeiError[index] = error
                            this.normalizeLine(index, false)
                        },
                        commitImeiDraft(index) {
                            const draft = String(this.imeiDraft[index] ?? '').trim()

                            if (draft === '') {
                                return
                            }

                            this.addImeis(index, draft)
                            this.imeiDraft[index] = ''
                        },
                        pasteImeis(index, event) {
                            const text = event.clipboardData?.getData('text') ?? ''
                            this.addImeis(index, text)
                            this.imeiDraft[index] = ''
                        },
                        removeImei(index, imei) {
                            const line = this.lines[index]

                            if (! line?.has_imei || ! Array.isArray(line.imeis)) {
                                return
                            }

                            line.imeis = line.imeis.filter((value) => value !== imei)
                            this.imeiError[index] = ''
                            this.normalizeLine(index, false)
                        },
                        focusImeiInput(index) {
                            if (index === null || index === undefined) {
                                return
                            }

                            this.$nextTick(() => {
                                const inputs = [...this.$root.querySelectorAll('[data-imei-input=' + index + ']')]
                                const visible = inputs.find((input) => input.offsetParent !== null)
                                visible?.focus()
                            })
                        },
                    }"
                    x-init="$watch('$wire.imeiFocusIndex', (index) => focusImeiInput(index))"
                >
                    {{-- Mobile: line cards --}}
                    <div class="divide-y divide-gray-200 bg-white md:hidden dark:divide-white/10 dark:bg-gray-900">
                        <div
                            x-show="! lines?.length"
                            x-cloak
                            class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400"
                        >
                            {{ __('Select a product to add a purchase line.') }}
                        </div>
                        <template x-for="(line, index) in lines" :key="'m-' + line.product_id + '-' + index">
                            <article class="space-y-3 p-3 sm:p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <span
                                            class="mb-1 inline-block rounded bg-brand/15 px-2 py-0.5 text-xs font-semibold text-brand-ink dark:text-brand-soft"
                                            x-text="'#' + (index + 1)"
                                        ></span>
                                        <h3
                                            class="break-words text-sm font-semibold text-gray-900 dark:text-white"
                                            x-text="line.product_name"
                                        ></h3>
                                    </div>
                                    <button
                                        type="button"
                                        class="inline-flex size-9 shrink-0 items-center justify-center rounded-md text-brand transition hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10"
                                        x-on:click="$wire.removeLine(index)"
                                        aria-label="{{ __('Remove line') }}"
                                    >
                                        <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                    </button>
                                </div>

                                <div x-show="line.has_imei" x-cloak>
                                    @include('filament.pages.add-purchase-imei-tags')
                                </div>
                                <div class="grid grid-cols-2 gap-2" x-show="! line.has_imei && line.has_sub_unit">
                                    <label class="block">
                                        <span class="mb-1 block truncate text-center text-[10px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400" x-text="line.main_unit_name"></span>
                                        <input type="number" min="0" step="1" max="999999" class="{{ $lineInputClass }} text-center" x-model.number="line.qty_main" x-on:blur="normalizeLine(index)" />
                                    </label>
                                    <label class="block">
                                        <span class="mb-1 block truncate text-center text-[10px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400" x-text="line.sub_unit_name"></span>
                                        <input type="number" min="0" step="1" max="999999" class="{{ $lineInputClass }} text-center" x-model.number="line.qty_sub" x-on:blur="normalizeLine(index)" />
                                    </label>
                                </div>
                                <label class="block" x-show="! line.has_imei && ! line.has_sub_unit">
                                    <span class="mb-1 block text-center text-[10px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400" x-text="line.main_unit_name"></span>
                                    <input type="number" min="1" step="1" max="999999" class="{{ $lineInputClass }} text-center" x-model.number="line.qty_main" x-on:blur="normalizeLine(index)" />
                                </label>

                                <div class="grid grid-cols-2 gap-2">
                                    <label class="block">
                                        <span class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Rate') }}</span>
                                        <input type="number" min="0" step="0.01" max="9999999999.99" class="{{ $lineInputClass }} text-right" x-model="line.rate" x-on:blur="normalizeLine(index)" />
                                    </label>
                                    <div>
                                        <span class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Sub Total') }}</span>
                                        <p class="rounded-md bg-gray-50 px-2 py-1.5 text-right text-sm font-semibold text-gray-900 dark:bg-white/5 dark:text-white" x-text="lineSubTotal(line)"></p>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>

                    {{-- Desktop: table --}}
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full min-w-[44rem] table-fixed border-collapse text-sm text-gray-900 dark:text-white">
                            <colgroup>
                                <col class="w-12" />
                                <col />
                                <col class="w-[7.5rem]" />
                                <col class="w-[18rem]" />
                                <col class="w-[7.5rem]" />
                                <col class="w-12" />
                            </colgroup>
                            <thead class="bg-brand text-white">
                                <tr>
                                    <th scope="col" class="{{ $headerCellClass }}">
                                        {{ __('#SL') }}
                                    </th>
                                    <th scope="col" class="{{ $headerCellClass }}">
                                        {{ __('Product') }}
                                    </th>
                                    <th scope="col" class="{{ $headerCellClass }}">
                                        {{ __('Rate') }}
                                    </th>
                                    <th scope="col" class="{{ $headerCellClass }}">
                                        {{ __('Qty') }}
                                    </th>
                                    <th scope="col" class="{{ $headerCellClass }}">
                                        {{ __('Sub Total') }}
                                    </th>
                                    <th scope="col" class="{{ $headerCellClass }}" aria-label="{{ __('Remove line') }}">
                                        <span class="inline-flex justify-center">
                                            <svg
                                                class="size-5"
                                                xmlns="http://www.w3.org/2000/svg"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke-width="1.5"
                                                stroke="currentColor"
                                                aria-hidden="true"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"
                                                />
                                            </svg>
                                        </span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white dark:divide-white/10 dark:bg-gray-900">
                                <template x-for="(line, index) in lines" :key="'desktop-' + line.product_id + '-' + index">
                                    <tr>
                                        <td
                                            class="border-r border-gray-200 px-3 py-2 text-center dark:border-white/10"
                                            x-text="index + 1"
                                        ></td>
                                        <td
                                            class="border-r border-gray-200 px-3 py-2 break-words dark:border-white/10"
                                            x-text="line.product_name"
                                        ></td>
                                        <td class="border-r border-gray-200 px-2 py-2 dark:border-white/10">
                                            <input
                                                type="number"
                                                min="0"
                                                step="0.01" max="9999999999.99"
                                                class="{{ $lineInputClass }} text-right"
                                                x-model="line.rate"
                                                x-on:blur="normalizeLine(index)"
                                            />
                                        </td>
                                        <td class="border-r border-gray-200 px-2 py-2 align-middle dark:border-white/10">
                                            <div x-show="line.has_imei" x-cloak>
                                                @include('filament.pages.add-purchase-imei-tags')
                                            </div>
                                            <div class="mx-auto flex w-20 flex-col items-center gap-0.5" x-show="! line.has_imei && ! line.has_sub_unit">
                                                <span class="truncate text-[10px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400" x-text="line.main_unit_name"></span>
                                                <input type="number" min="1" step="1" max="999999" class="{{ $lineInputClass }} text-center" x-model.number="line.qty_main" x-on:blur="normalizeLine(index)" />
                                            </div>
                                            <div class="flex flex-nowrap items-end justify-center gap-1.5" x-show="! line.has_imei && line.has_sub_unit">
                                                <label class="flex w-[5.5rem] shrink-0 flex-col items-center gap-0.5">
                                                    <span class="max-w-full truncate text-[10px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400" x-text="line.main_unit_name"></span>
                                                    <input type="number" min="0" step="1" max="999999" class="{{ $lineInputClass }} text-center" x-model.number="line.qty_main" x-on:blur="normalizeLine(index)" />
                                                </label>
                                                <label class="flex w-[5.5rem] shrink-0 flex-col items-center gap-0.5">
                                                    <span class="max-w-full truncate text-[10px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400" x-text="line.sub_unit_name"></span>
                                                    <input type="number" min="0" step="1" max="999999" class="{{ $lineInputClass }} text-center" x-model.number="line.qty_sub" x-on:blur="normalizeLine(index)" />
                                                </label>
                                            </div>
                                        </td>
                                        <td
                                            class="border-r border-gray-200 px-3 py-2 text-right align-middle font-semibold dark:border-white/10"
                                            x-text="lineSubTotal(line)"
                                        ></td>
                                        <td class="px-3 py-2 text-center">
                                            <button
                                                type="button"
                                                class="inline-flex text-gray-500 transition hover:text-red-600 dark:text-gray-400 dark:hover:text-red-400"
                                                x-on:click="$wire.removeLine(index)"
                                                aria-label="{{ __('Remove line') }}"
                                            >
                                                <svg
                                                    class="size-5"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke-width="1.5"
                                                    stroke="currentColor"
                                                    aria-hidden="true"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"
                                                    />
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="! lines?.length" x-cloak>
                                    <td
                                        colspan="6"
                                        class="px-3 py-8 text-center text-gray-500 dark:text-gray-400"
                                    >
                                        {{ __('Select a product to add a purchase line.') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center justify-end bg-brand px-4 py-2.5 text-sm font-medium text-white dark:bg-brand-hover">
                        {{ __('Grand Total:') }}
                        <span class="ms-1 text-base font-bold" x-text="grandTotalFormatted()"></span>
                        <span class="ms-1">{{ $currency }}</span>
                    </div>
                </div>

                <div>
                    <button
                        type="button"
                        wire:click="attemptPayment"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand/50 focus-visible:ring-offset-2 sm:w-auto dark:ring-offset-gray-900"
                    >
                        <svg
                            class="size-5"
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="1.5"
                            stroke="currentColor"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.34 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"
                            />
                        </svg>
                        {{ __('Payment') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@include('filament.pages.add-purchase-payment-modal')

<div
    class="mt-6 border-b border-gray-200 dark:border-white/10"
    aria-hidden="true"
></div>