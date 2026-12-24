@php
    $currency = \App\Models\Setting::currencyName();
    $hasImei = (bool) \App\Models\Setting::current()->has_imei;
    $inputClass = 'block w-full min-w-0 rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder:text-gray-400 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand dark:border-white/10 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500';
    $cellInputClass = 'block w-full min-w-0 rounded-md border border-brand/70 bg-white px-2 py-1.5 text-center text-sm text-gray-900 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand dark:border-brand/50 dark:bg-gray-950 dark:text-white';
    $headerCellClass = 'border-r border-white/25 px-2 py-2.5 text-center text-sm font-semibold text-white last:border-r-0';
@endphp

<div
    class="grid gap-6 lg:grid-cols-12"
    x-data="{
        lines: $wire.$entangle('lines', false),
        barcode: $wire.$entangle('barcodeInput', false),
        serial: $wire.$entangle('serialInput', false),
        cartTotal: '0.00',
        imeiDraft: {},
        imeiError: {},
        imeiMessages: {
            tooLong: @js(__('IMEI must be 20 digits or fewer')),
            duplicate: @js(__('This IMEI is already added')),
            max: @js(__('A line can include at most 500 IMEIs')),
            stock: @js(__('Sale quantity exceeds available stock.')),
        },
        init() {
            this.syncCartTotal()
            this.$watch('lines', () => this.syncCartTotal())
        },
        syncCartTotal() {
            if (Array.isArray(this.lines)) {
                this.lines.forEach((line) => {
                    const next = this.lineSubTotal(line)

                    if (line.sub_total !== next) {
                        line.sub_total = next
                    }
                })
            }

            this.cartTotal = this.grandTotalFormatted()
        },
        lineLabel(line) {
            return line?.product_name ?? ''
        },
        lineSubTotal(line) {
            const rate = parseFloat(String(line?.rate ?? '')) || 0
            const main = line?.has_imei
                ? (Array.isArray(line.imeis) ? line.imeis.length : 0)
                : (parseInt(String(line?.qty_main ?? 0), 10) || 0)
            const sub = parseInt(String(line?.qty_sub ?? 0), 10) || 0

            if (line?.has_sub_unit) {
                const factor = parseInt(String(line?.related_by_value ?? 1), 10) || 1
                const totalSub = (main * factor) + sub

                return ((rate * totalSub) / factor).toFixed(2)
            }

            return (rate * main).toFixed(2)
        },
        grandTotalFormatted() {
            if (! Array.isArray(this.lines) || this.lines.length === 0) {
                return '0.00'
            }

            return this.lines
                .reduce((sum, line) => sum + parseFloat(this.lineSubTotal(line)), 0)
                .toFixed(2)
        },
        normalizeLine(index, sync = true) {
            const line = this.lines[index]

            if (! line) {
                return
            }

            const rate = parseFloat(String(line.rate))

            if (Number.isFinite(rate) && rate >= 0 && rate <= 9999999999.99) {
                line.rate = rate.toFixed(2)
            }

            if (line.has_imei) {
                if (! Array.isArray(line.imeis)) {
                    line.imeis = []
                }

                line.qty_main = line.imeis.length
                line.qty_sub = 0
            } else if (line.has_sub_unit) {
                const factor = parseInt(String(line.related_by_value ?? 1), 10) || 1
                let main = parseInt(String(line.qty_main), 10) || 0
                let sub = parseInt(String(line.qty_sub), 10) || 0
                let total = (main * factor) + sub

                line.qty_main = Math.floor(total / factor)
                line.qty_sub = total % factor
            } else {
                line.qty_main = parseInt(String(line.qty_main), 10) || 0
                line.qty_sub = 0
            }

            line.sub_total = this.lineSubTotal(line)
            this.syncCartTotal()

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
            const stock = parseInt(String(line.available_stock ?? 0), 10) || 0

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

                if (line.imeis.length >= stock) {
                    error = this.imeiMessages.stock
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
        refreshLineMoney(index) {
            const line = this.lines[index]

            if (! line) {
                this.syncCartTotal()

                return
            }

            line.sub_total = this.lineSubTotal(line)
            this.syncCartTotal()
        },
        submitBarcode() {
            const code = (this.barcode ?? '').trim()

            if (! code) {
                return
            }

            $wire.appendProductLineByCode(code).then(() => {
                this.$nextTick(() => this.$refs.barcodeScan?.focus())
            })
        },
        submitSerial() {
            const serial = (this.serial ?? '').trim()

            if (! serial) {
                return
            }

            $wire.appendProductLineBySerial(serial).then(() => {
                this.$nextTick(() => this.$refs.serialScan?.focus())
            })
        },
        productQuery: '',
        productResults: [],
        productSearchOpen: false,
        productLoading: false,
        productSearchToken: 0,
        searchProducts() {
            const query = this.productQuery.trim()
            const token = ++this.productSearchToken

            if (query === '') {
                this.productLoading = false
                this.productResults = []
                this.productSearchOpen = false

                return
            }

            this.productLoading = true
            this.productSearchOpen = true

            $wire.searchProducts(query).then((results) => {
                if (token !== this.productSearchToken) {
                    return
                }

                this.productResults = Array.isArray(results) ? results : []
                this.productLoading = false
                this.productSearchOpen = this.productResults.length > 0
            }).catch(() => {
                if (token !== this.productSearchToken) {
                    return
                }

                this.productLoading = false
                this.productSearchOpen = false
            })
        },
        selectProduct(productId) {
            $wire.appendProductLine(Number(productId))
            this.productQuery = ''
            this.productResults = []
            this.productSearchOpen = false
            this.productLoading = false
        },
    }"
    x-init="$nextTick(() => $refs.barcodeScan?.focus()); $watch('$wire.imeiFocusIndex', (index) => focusImeiInput(index))"
>
    <div class="space-y-3 lg:col-span-7">
        <section
            class="space-y-3 rounded-xl bg-white p-3 shadow-sm ring-1 ring-gray-950/5 sm:p-4 dark:bg-gray-900 dark:ring-white/10"
            aria-label="{{ __('Point of sale cart') }}"
        >
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-brand">
                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM9.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 9.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM9.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5Z" />
                    </svg>
                </span>
                <input
                    x-ref="barcodeScan"
                    type="text"
                    class="{{ $inputClass }} pl-10"
                    placeholder="{{ __('Scan Barcode') }}"
                    autocomplete="off"
                    x-model="barcode"
                    x-on:keydown.enter.prevent="submitBarcode()"
                />
            </div>

            @if ($hasImei)
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-brand">
                        <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 8.25h15m-16.5 7.5h15m-1.8-13.5-3.9 19.5m-2.1-19.5-3.9 19.5" />
                        </svg>
                    </span>
                    <input
                        x-ref="serialScan"
                        type="text"
                        class="{{ $inputClass }} pl-10"
                        placeholder="{{ __('Search Serial') }}"
                        autocomplete="off"
                        x-model="serial"
                        x-on:keydown.enter.prevent="submitSerial()"
                    />
                </div>
            @endif

            <div class="relative" x-on:click.outside="productSearchOpen = false">
                <input
                    type="text"
                    class="{{ $inputClass }} pr-10"
                    placeholder="{{ __('Start to write product name...') }}"
                    autocomplete="off"
                    role="combobox"
                    aria-autocomplete="list"
                    :aria-expanded="productSearchOpen"
                    :aria-busy="productLoading"
                    x-model="productQuery"
                    x-on:input.debounce.250ms="searchProducts()"
                    x-on:focus="productSearchOpen = productResults.length > 0 || productLoading"
                    x-on:keydown.escape="productSearchOpen = false"
                    x-on:keydown.enter.prevent="! productLoading && productResults[0] && selectProduct(productResults[0].id)"
                />
                <span
                    x-show="productLoading"
                    x-cloak
                    class="pointer-events-none absolute inset-y-0 right-0 flex w-10 items-center justify-center text-brand"
                    aria-hidden="true"
                >
                    <svg class="size-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                </span>
                <ul
                    x-show="productSearchOpen"
                    x-cloak
                    class="absolute z-30 mt-1 max-h-60 w-full overflow-auto rounded-md border border-gray-200 bg-white py-1 shadow-lg dark:border-white/10 dark:bg-gray-900"
                    role="listbox"
                >
                    <li
                        x-show="productLoading"
                        x-cloak
                        class="px-3 py-2 text-sm text-gray-500 dark:text-gray-400"
                    >
                        {{ __('Searching…') }}
                    </li>
                    <template x-for="item in productResults" :key="item.id">
                        <li x-show="! productLoading">
                            <button
                                type="button"
                                class="block w-full px-3 py-2 text-left text-sm text-gray-900 hover:bg-brand/10 dark:text-white"
                                role="option"
                                x-text="item.label"
                                x-on:click="selectProduct(item.id)"
                            ></button>
                        </li>
                    </template>
                </ul>
            </div>

            <input
                type="date"
                class="{{ $inputClass }}"
                wire:model="sale_date"
            />

            <div class="flex items-center gap-2">
                <div class="min-w-0 flex-1">
                    {{ $getChildSchema() }}
                </div>
                <button
                    type="button"
                    class="inline-flex h-9 shrink-0 items-center rounded-lg bg-brand px-5 text-sm leading-6 font-semibold text-white shadow-sm transition hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2 dark:focus:ring-offset-gray-900"
                    wire:click="openCustomerModal"
                >
                    {{ __('Add') }}
                </button>
            </div>

            <div class="overflow-hidden rounded-md ring-1 ring-gray-200 dark:ring-white/10" wire:ignore>
                <div
                    class="flex min-h-[8rem] flex-col items-center justify-center gap-2 bg-white px-4 py-8 text-center dark:bg-gray-900"
                    x-show="! lines?.length"
                    x-cloak
                >
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('Scan a barcode or add products to begin.') }}
                    </p>
                </div>

                {{-- Mobile: stacked cards --}}
                <div class="divide-y divide-gray-200 bg-white lg:hidden dark:divide-white/10 dark:bg-gray-900" x-show="lines?.length">
                    <template x-for="(line, index) in lines" :key="'m-' + line.product_id + '-' + index">
                        <article class="space-y-3 p-3">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="min-w-0 flex-1 break-words text-sm font-semibold text-gray-900 dark:text-white" x-text="lineLabel(line)"></h3>
                                <button
                                    type="button"
                                    class="inline-flex shrink-0 rounded p-1 text-brand hover:text-red-600"
                                    x-on:click="$wire.removeLine(index)"
                                    aria-label="{{ __('Remove line') }}"
                                >
                                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                    </svg>
                                </button>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div class="col-span-2" x-show="line.has_imei" x-cloak>
                                    @include('filament.pages.add-purchase-imei-tags')
                                </div>
                                <template x-if="line.has_sub_unit && ! line.has_imei">
                                    <div class="col-span-2 grid grid-cols-2 gap-2">
                                        <label class="block">
                                            <span class="mb-1 block text-center text-[10px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400" x-text="line.main_unit_name"></span>
                                            <input type="number" min="0" max="999999" step="1" class="{{ $cellInputClass }}" x-model.number="line.qty_main" x-on:input="refreshLineMoney(index)" x-on:blur="normalizeLine(index)" />
                                        </label>
                                        <label class="block">
                                            <span class="mb-1 block text-center text-[10px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400" x-text="line.sub_unit_name"></span>
                                            <input type="number" min="0" max="999999" step="1" class="{{ $cellInputClass }}" x-model.number="line.qty_sub" x-on:input="refreshLineMoney(index)" x-on:blur="normalizeLine(index)" />
                                        </label>
                                    </div>
                                </template>
                                <template x-if="! line.has_sub_unit && ! line.has_imei">
                                    <label class="col-span-2 block">
                                        <span class="mb-1 block text-center text-[10px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400" x-text="line.main_unit_name || 'pc'"></span>
                                        <input type="number" min="0" max="999999" step="1" class="{{ $cellInputClass }}" x-model.number="line.qty_main" x-on:input="refreshLineMoney(index)" x-on:blur="normalizeLine(index)" />
                                    </label>
                                </template>
                                <label class="block">
                                    <span class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Price') }}</span>
                                    <input type="text" inputmode="decimal" class="{{ $cellInputClass }}" x-model="line.rate" x-on:blur="normalizeLine(index)" />
                                </label>
                                <label class="block">
                                    <span class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Sub T') }}</span>
                                    <input type="text" class="{{ $cellInputClass }} bg-gray-50 dark:bg-gray-800/50" :value="line.sub_total" readonly tabindex="-1" />
                                </label>
                            </div>
                        </article>
                    </template>
                </div>

                {{-- Desktop: table --}}
                <div class="hidden overflow-x-auto lg:block" x-show="lines?.length">
                    <table class="w-full min-w-[36rem] table-fixed border-collapse text-sm">
                        <colgroup>
                            <col />
                            <col class="w-[14rem]" />
                            <col class="w-[6.5rem]" />
                            <col class="w-[6.5rem]" />
                            <col class="w-12" />
                        </colgroup>
                        <thead class="bg-brand text-white">
                            <tr>
                                <th scope="col" class="{{ $headerCellClass }} text-start">{{ __('Name') }}</th>
                                <th scope="col" class="{{ $headerCellClass }}">{{ __('Quantity') }}</th>
                                <th scope="col" class="{{ $headerCellClass }}">{{ __('Price') }}</th>
                                <th scope="col" class="{{ $headerCellClass }}">{{ __('Sub T') }}</th>
                                <th scope="col" class="{{ $headerCellClass }}" aria-label="{{ __('Remove') }}">
                                    <svg class="mx-auto size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                    </svg>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-900">
                            <template x-for="(line, index) in lines" :key="'d-' + line.product_id + '-' + index">
                                <tr class="border-t border-gray-100 dark:border-white/10">
                                    <td class="px-3 py-2 align-middle text-sm font-medium text-gray-900 dark:text-white">
                                        <span class="break-words" x-text="lineLabel(line)"></span>
                                    </td>
                                    <td class="px-2 py-2 align-middle">
                                        <div x-show="line.has_imei" x-cloak>
                                            @include('filament.pages.add-purchase-imei-tags')
                                        </div>
                                        <template x-if="line.has_sub_unit && ! line.has_imei">
                                            <div class="flex flex-nowrap items-end justify-center gap-1.5">
                                                <label class="flex w-14 shrink-0 flex-col items-center gap-0.5">
                                                    <span class="max-w-full truncate text-[10px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400" x-text="line.main_unit_name"></span>
                                                    <input type="number" min="0" max="999999" step="1" class="{{ $cellInputClass }}" x-model.number="line.qty_main" x-on:input="refreshLineMoney(index)" x-on:blur="normalizeLine(index)" />
                                                </label>
                                                <label class="flex w-14 shrink-0 flex-col items-center gap-0.5">
                                                    <span class="max-w-full truncate text-[10px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400" x-text="line.sub_unit_name"></span>
                                                    <input type="number" min="0" max="999999" step="1" class="{{ $cellInputClass }}" x-model.number="line.qty_sub" x-on:input="refreshLineMoney(index)" x-on:blur="normalizeLine(index)" />
                                                </label>
                                            </div>
                                        </template>
                                        <template x-if="! line.has_sub_unit && ! line.has_imei">
                                            <label class="mx-auto flex w-16 flex-col items-center gap-0.5">
                                                <span class="text-[10px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400" x-text="line.main_unit_name || 'pc'"></span>
                                                <input type="number" min="0" max="999999" step="1" class="{{ $cellInputClass }}" x-model.number="line.qty_main" x-on:input="refreshLineMoney(index)" x-on:blur="normalizeLine(index)" />
                                            </label>
                                        </template>
                                    </td>
                                    <td class="px-2 py-2 align-middle">
                                        <input type="text" inputmode="decimal" class="{{ $cellInputClass }}" x-model="line.rate" x-on:blur="normalizeLine(index)" />
                                    </td>
                                    <td class="px-2 py-2 align-middle">
                                        <input type="text" class="{{ $cellInputClass }} bg-gray-50 dark:bg-gray-800/50" :value="line.sub_total" readonly tabindex="-1" />
                                    </td>
                                    <td class="px-1 py-2 text-center align-middle">
                                        <button type="button" class="rounded p-1 text-brand hover:text-red-600" x-on:click="$wire.removeLine(index)" aria-label="{{ __('Remove line') }}">
                                            <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-end bg-brand px-4 py-2.5 text-white dark:bg-brand-hover">
                    <p class="text-sm font-medium">
                        {{ __('Total') }}:
                        <span class="text-base font-bold" x-text="cartTotal">0.00</span>
                        {{ $currency }}
                    </p>
                </div>
            </div>

            <div class="flex justify-center pt-1">
                <button
                    type="button"
                    class="inline-flex w-full max-w-xs items-center justify-center gap-2 rounded-md bg-brand px-8 py-2.5 text-sm font-semibold uppercase tracking-wide text-white shadow-sm transition hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2 sm:w-auto dark:focus:ring-offset-gray-900"
                    wire:click="attemptPayment"
                >
                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.34 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                    </svg>
                    {{ __('Payment') }}
                </button>
            </div>
        </section>
    </div>

    <aside class="lg:col-span-5">
        @php
            $productPage = $this->productCards();
        @endphp
        <section
            class="flex flex-col overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 lg:max-h-[calc(100vh-6rem)] dark:bg-gray-900 dark:ring-white/10"
            aria-label="{{ __('Products') }}"
        >
            <div class="space-y-2 border-b border-gray-200 p-3 dark:border-white/10">
                <label class="sr-only" for="pos-product-grid-search">{{ __('Search products') }}</label>
                <input
                    id="pos-product-grid-search"
                    type="search"
                    class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand dark:border-white/10 dark:bg-gray-900 dark:text-white"
                    placeholder="{{ __('Search name or code') }}"
                    wire:model.live.debounce.300ms="productSearch"
                />
                <label class="sr-only" for="pos-product-category">{{ __('Category') }}</label>
                <select
                    id="pos-product-category"
                    class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand dark:border-white/10 dark:bg-gray-900 dark:text-white"
                    wire:model.live="productCategoryId"
                >
                    <option value="">{{ __('All categories') }}</option>
                    @foreach ($this->productCategories() as $category)
                        <option value="{{ $category['id'] }}">{{ $category['name'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto p-3">
                @if ($productPage->isEmpty())
                    <p class="px-2 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                        {{ __('No products match this search.') }}
                    </p>
                @else
                    <div class="grid grid-cols-2 gap-2 lg:grid-cols-3">
                        @foreach ($productPage as $card)
                            <button
                                type="button"
                                class="flex flex-col items-center rounded-lg border border-gray-200 bg-white px-2 py-3 text-center transition hover:border-brand hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand dark:border-white/10 dark:bg-gray-900 dark:hover:bg-white/5"
                                wire:key="pos-product-{{ $card['id'] }}"
                                wire:click="appendProductLine({{ $card['id'] }})"
                            >
                                <span class="mb-2 flex h-16 w-full items-center justify-center overflow-hidden rounded-md border border-gray-200 bg-gray-50 dark:border-white/10 dark:bg-gray-800">
                                    <img
                                        src="{{ $card['image_url'] }}"
                                        alt=""
                                        class="size-full object-contain"
                                    />
                                </span>
                                <span class="line-clamp-2 text-xs font-medium text-gray-700 dark:text-gray-200">
                                    {{ $card['name'] }}@if (filled($card['code'])) - {{ $card['code'] }}@endif
                                </span>
                                <span class="mt-1 text-xs font-semibold text-slate-500 dark:text-slate-400">
                                    {{ $card['price'] }} {{ $currency }}
                                </span>
                                <span class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                                    {{ __('Stock') }} : {{ $card['stock'] }}
                                </span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($productPage->hasPages())
                <nav class="flex items-center justify-between gap-2 border-t border-gray-200 px-3 py-2 dark:border-white/10" aria-label="{{ __('Product pages') }}">
                    <button
                        type="button"
                        class="rounded-md px-2 py-1 text-sm font-medium text-gray-700 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-40 dark:text-gray-200 dark:hover:bg-white/10"
                        wire:click="previousPage"
                        @disabled($productPage->onFirstPage())
                    >
                        {{ __('Previous') }}
                    </button>
                    <span class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $productPage->currentPage() }} / {{ $productPage->lastPage() }}
                    </span>
                    <button
                        type="button"
                        class="rounded-md px-2 py-1 text-sm font-medium text-gray-700 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-40 dark:text-gray-200 dark:hover:bg-white/10"
                        wire:click="nextPage"
                        @disabled(! $productPage->hasMorePages())
                    >
                        {{ __('Next') }}
                    </button>
                </nav>
            @endif
        </section>
    </aside>
</div>

@php
    $modalInputClass = 'block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand dark:border-white/10 dark:bg-gray-900 dark:text-white';
@endphp

<div
    class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto px-4 py-8"
    x-cloak
    x-show="$wire.showCustomerModal"
    x-on:keydown.escape.window="$wire.closeCustomerModal()"
    role="dialog"
    aria-modal="true"
    aria-labelledby="pos-add-customer-title"
>
    <div
        class="absolute inset-0 bg-gray-950/50"
        wire:click="closeCustomerModal"
    ></div>

    <div
        class="relative z-10 w-full max-w-lg overflow-hidden rounded-lg bg-white shadow-xl dark:bg-gray-900"
        wire:click.stop
    >
        <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4 dark:border-white/10">
            <h2 id="pos-add-customer-title" class="text-lg font-semibold text-gray-950 dark:text-white">
                {{ __('Add customer') }}
            </h2>
            <button
                type="button"
                class="rounded-md p-1 text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10"
                wire:click="closeCustomerModal"
                aria-label="{{ __('Close') }}"
            >
                <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form class="space-y-4 px-5 py-4" wire:submit="saveCustomer">
            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200" for="new_customer_name">
                    {{ __('Customer name') }} <span class="text-red-600">*</span>
                </label>
                <input id="new_customer_name" type="text" class="{{ $modalInputClass }}" wire:model="new_customer_name" required />
                @error('new_customer_name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200" for="new_customer_email">
                    {{ __('Email') }}
                </label>
                <input id="new_customer_email" type="email" class="{{ $modalInputClass }}" wire:model="new_customer_email" />
                @error('new_customer_email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200" for="new_customer_phone">
                    {{ __('Phone') }}
                </label>
                <input id="new_customer_phone" type="tel" class="{{ $modalInputClass }}" wire:model="new_customer_phone" />
                @error('new_customer_phone')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200" for="new_customer_address">
                    {{ __('Address') }}
                </label>
                <textarea id="new_customer_address" rows="2" class="{{ $modalInputClass }}" wire:model="new_customer_address"></textarea>
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200" for="new_customer_note">
                    {{ __('Note') }}
                </label>
                <textarea id="new_customer_note" rows="2" class="{{ $modalInputClass }}" wire:model="new_customer_note"></textarea>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200" for="new_customer_opening_receivable">
                        {{ __('Opening receivable') }}
                    </label>
                    <input id="new_customer_opening_receivable" type="number" min="0" max="9999999999.99" step="0.01" class="{{ $modalInputClass }}" wire:model="new_customer_opening_receivable" />
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">আগের বাকি। এই টাকা কাস্টমার দোকানকে দেবে।</p>
                    @error('new_customer_opening_receivable')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200" for="new_customer_opening_payable">
                        {{ __('Opening payable') }}
                    </label>
                    <input id="new_customer_opening_payable" type="number" min="0" max="9999999999.99" step="0.01" class="{{ $modalInputClass }}" wire:model="new_customer_opening_payable" />
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">অগ্রিম। এই টাকা দোকান কাস্টমারকে ফেরত দেবে।</p>
                    @error('new_customer_opening_payable')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-gray-200 pt-4 dark:border-white/10">
                <button
                    type="button"
                    class="rounded-md border border-gray-300 bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-200 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200"
                    wire:click="closeCustomerModal"
                >
                    {{ __('Cancel') }}
                </button>
                <button
                    type="submit"
                    class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-hover"
                >
                    {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</div>

<div
    class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto px-4 py-8"
    x-cloak
    x-show="$wire.showPaymentModal"
    x-on:keydown.escape.window="$wire.closePaymentModal()"
    role="dialog"
    aria-modal="true"
    aria-labelledby="pos-payment-title"
>
    <div
        class="absolute inset-0 bg-gray-950/50"
        wire:click="closePaymentModal"
    ></div>

    <div
        class="relative z-10 w-full max-w-3xl overflow-hidden rounded-lg bg-white shadow-xl dark:bg-gray-900"
        wire:click.stop
        x-data="{
            rows: $wire.$entangle('payment_rows', false),
            walletAmount: $wire.$entangle('wallet_pay_amount', false),
            useWallet: $wire.$entangle('use_customer_wallet', false),
            discount: $wire.$entangle('payment_discount', false),
            walkInCustomer: $wire.$entangle('payment_customer_is_default', false),
            canSendSms: $wire.$entangle('payment_customer_can_send_sms', false),
            sendOrderSms: $wire.$entangle('send_order_sms', false),
            saving: false,
            init() {
                this.$watch('useWallet', (use) => {
                    if (! use) {
                        this.walletAmount = ''
                    }
                })
            },
            total() {
                return Math.round((parseFloat($wire.payment_total_receivable) || 0) * 100) / 100
            },
            advance() {
                return Math.round((parseFloat($wire.customer_advance) || 0) * 100) / 100
            },
            discountAmount() {
                const raw = String(this.discount ?? '').trim()
                const total = this.total()

                if (raw === '') {
                    return 0
                }

                const isPercent = raw.endsWith('%')
                const numeric = (isPercent ? raw.slice(0, -1) : raw).trim()
                const value = Number(numeric)

                if (! Number.isFinite(value) || value < 0 || (isPercent && value > 100)) {
                    return 0
                }

                if (isPercent) {
                    return Math.round((total * value / 100) * 100) / 100
                }

                return Math.round(Math.min(total, value) * 100) / 100
            },
            afterDiscount() {
                return Math.round((this.total() - this.discountAmount()) * 100) / 100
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
                const total = this.afterDiscount()
                const paid = Math.round((this.cashPaid() + this.walletPaid()) * 100) / 100

                return Math.round((total - Math.min(total, paid)) * 100) / 100
            },
            formatMoney(amount) {
                return '(' + Math.abs(amount).toFixed(2) + ' ' + @js($currency) + ')'
            },
            payFull() {
                const accountId = this.rows[0]?.account_id ?? ''
                this.useWallet = false
                this.walletAmount = ''
                this.rows = [{ account_id: accountId, amount: this.afterDiscount().toFixed(2) }]
            },
            fillDue(index) {
                let other = 0

                this.rows.forEach((row, rowIndex) => {
                    if (rowIndex === index) {
                        return
                    }

                    other += Math.max(0, parseFloat(row.amount) || 0)
                })

                const remaining = Math.max(0, Math.round((this.afterDiscount() - other - this.walletPaid()) * 100) / 100)
                this.rows[index].amount = remaining.toFixed(2)
            },
            applyAdvance() {
                const room = Math.max(0, Math.round((this.afterDiscount() - this.cashPaid()) * 100) / 100)
                const amount = Math.min(this.advance(), room)
                this.walletAmount = amount > 0 ? amount.toFixed(2) : ''
            },
            addRow() {
                this.rows.push({ account_id: '', amount: '' })
            },
            removeRow(index) {
                if (this.rows.length < 2) {
                    return
                }

                this.rows.splice(index, 1)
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
            placeOrder() {
                if (this.saving) {
                    return
                }

                this.saving = true

                $wire.submitOrder(
                    this.discount,
                    null,
                    this.rows.map((row) => ({
                        account_id: row.account_id ?? '',
                        amount: String(row.amount ?? ''),
                    })),
                    this.useWallet ? String(this.walletAmount ?? '') : '',
                    Boolean(this.useWallet),
                    Boolean(this.canSendSms && this.sendOrderSms),
                ).finally(() => {
                    this.saving = false
                })
            },
        }"
    >
        <div class="flex items-center justify-between px-5 py-4">
            <h2 id="pos-payment-title" class="text-2xl font-medium text-gray-600 dark:text-gray-200">
                {{ __('Payment') }}
            </h2>
            <button
                type="button"
                class="rounded-md p-1 text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10"
                wire:click="closePaymentModal"
                aria-label="{{ __('Close') }}"
            >
                <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="mx-5 overflow-hidden rounded-sm border border-gray-200 text-sm dark:border-white/10">
            <div class="grid grid-cols-1 border-b border-gray-200 sm:grid-cols-2 dark:border-white/10">
                <div class="flex items-center justify-between gap-3 border-b border-gray-200 px-4 py-3 sm:border-r sm:border-b-0 dark:border-white/10">
                    <span class="font-semibold text-gray-500 dark:text-gray-300">{{ __('Paying Items:') }}</span>
                    <span class="text-gray-500 dark:text-gray-300">({{ $this->payment_item_count }})</span>
                </div>
                <div class="flex items-center justify-between gap-3 px-4 py-3">
                    <span class="font-semibold text-gray-500 dark:text-gray-300">{{ __('Total Receivable:') }}</span>
                    <span class="text-gray-500 dark:text-gray-300">({{ number_format($this->payment_total_receivable, 2, '.', '') }} {{ $currency }})</span>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2">
                <div class="flex items-center justify-between gap-3 border-b border-gray-200 px-4 py-3 sm:border-r sm:border-b-0 dark:border-white/10">
                    <span class="font-semibold text-gray-500 dark:text-gray-300">{{ __('After Discount :') }}</span>
                    <span class="text-gray-500 dark:text-gray-300" x-text="formatMoney(afterDiscount())">({{ number_format($this->payment_total_receivable, 2, '.', '') }} {{ $currency }})</span>
                </div>
                <div class="flex items-center justify-between gap-3 px-4 py-3">
                    <span class="font-semibold text-gray-500 dark:text-gray-300">{{ __('Still to pay') }}</span>
                    <div class="flex items-center gap-2">
                        <span class="text-gray-500 dark:text-gray-300" x-text="formatMoney(due())">({{ number_format($this->payment_total_receivable, 2, '.', '') }} {{ $currency }})</span>
                        <button
                            type="button"
                            class="rounded bg-[#f5a524] px-2.5 py-1 text-xs font-bold tracking-wide text-white hover:bg-[#e09612]"
                            x-on:click="payFull()"
                        >
                            {{ __('PAID!') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

       

        <div class="space-y-4 px-5 py-5">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm text-gray-600 dark:text-gray-200" for="pos_payment_discount">
                        {{ __('Discount') }}
                    </label>
                    <input
                        id="pos_payment_discount"
                        type="text"
                        inputmode="decimal"
                        placeholder="{{ __('50 or 50%') }}"
                        class="block w-full rounded border border-brand bg-white px-3 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-1 focus:ring-brand dark:bg-gray-950 dark:text-white"
                        x-model="discount"
                    />
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('50 takes 50 :currency off. 50% takes half off.', ['currency' => $currency]) }}
                    </p>
                </div>
                <div>
                    <label class="mb-2 block text-sm text-gray-600 dark:text-gray-200" for="pos_payment_note">
                        {{ __('Note') }}
                    </label>
                    <textarea
                        id="pos_payment_note"
                        rows="3"
                        class="block min-h-[5.25rem] w-full resize-y rounded border border-brand bg-white px-3 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-1 focus:ring-brand dark:bg-gray-950 dark:text-white"
                        wire:model="payment_note"
                    ></textarea>
                </div>
            </div>

            @php
                $accounts = $this->paymentAccountOptions();
                $accountFieldClass = 'block min-w-0 flex-1 rounded border border-brand bg-white px-3 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-1 focus:ring-brand dark:bg-gray-950 dark:text-white';
                $amountFieldClass = 'block w-32 shrink-0 appearance-none rounded border border-brand bg-white px-3 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-1 focus:ring-brand dark:bg-gray-950 dark:text-white [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none';
            @endphp

            <div class="space-y-3">
                <p class="text-sm font-semibold text-gray-600 dark:text-gray-200">{{ __('Pay from accounts') }}</p>

                <template x-for="(row, index) in rows" :key="index">
                    <div class="flex flex-wrap items-center gap-2">
                        <select class="{{ $accountFieldClass }}" x-model="row.account_id">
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
                            class="{{ $amountFieldClass }}"
                            placeholder="0.00"
                            x-model="row.amount"
                            x-on:blur="row.amount = clampAmount(row.amount)"
                        />
                        <button
                            type="button"
                            class="shrink-0 rounded border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:bg-gray-900 dark:text-gray-200"
                            x-on:click="fillDue(index)"
                        >
                            {{ __('Fill due') }}
                        </button>
                        <button
                            type="button"
                            class="shrink-0 rounded border border-red-200 bg-white px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50 dark:border-red-400/30 dark:bg-gray-900"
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

            <div class="space-y-2" x-cloak x-show="advance() > 0">
                <label class="flex items-center gap-2 text-sm font-semibold text-gray-600 dark:text-gray-200">
                    <input
                        type="checkbox"
                        class="size-4 rounded border-gray-300 text-brand focus:ring-brand"
                        x-model="useWallet"
                    />
                    {{ __('Customer wallet') }}
                </label>

                <div x-cloak x-show="useWallet" class="space-y-2 pl-6">
                    <p class="text-sm text-gray-500 dark:text-gray-300">
                        {{ __('Available advance') }}: <span x-text="advance().toFixed(2)"></span> {{ $currency }}
                    </p>
                    <div class="flex items-center gap-2">
                        <input
                            id="pos_wallet_pay_amount"
                            type="number"
                            min="0"
                            max="9999999999.99"
                            step="0.01"
                            class="{{ $amountFieldClass }}"
                            placeholder="0.00"
                            x-model="walletAmount"
                            x-on:blur="walletAmount = clampAmount(walletAmount)"
                        />
                        <button
                            type="button"
                            class="shrink-0 rounded bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-40"
                            x-on:click="applyAdvance()"
                            x-bind:disabled="advance() <= 0"
                        >
                            {{ __('Use advance') }}
                        </button>
                    </div>
                </div>
            </div>

            <div class="space-y-2" x-cloak x-show="canSendSms">
                <label class="flex items-center gap-2 text-sm font-semibold text-gray-600 dark:text-gray-200">
                    <input
                        type="checkbox"
                        class="size-4 rounded border-gray-300 text-brand focus:ring-brand"
                        x-model="sendOrderSms"
                    />
                    {{ __('SMS send') }}
                </label>
            </div>

            <div class="flex justify-end gap-3 pt-4">
                <button
                    type="button"
                    class="rounded bg-gray-200 px-5 py-2.5 text-sm font-bold tracking-wide text-gray-600 hover:bg-gray-300 dark:bg-gray-700 dark:text-gray-100"
                    wire:click="closePaymentModal"
                >
                    {{ __('CANCEL') }}
                </button>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded bg-brand px-5 py-2.5 text-sm font-bold tracking-wide text-white hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-60"
                    x-on:click="placeOrder()"
                    x-bind:disabled="saving"
                >
                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                    </svg>
                    {{ __('ORDER') }}
                </button>
            </div>
        </div>
    </div>
</div>