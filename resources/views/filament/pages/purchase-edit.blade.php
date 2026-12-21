@php
    $purchase = $this->purchase;
    $money = fn (float $amount): string => number_format($amount, 2);
    $inputClass = 'border border-zinc-300 bg-white text-center tabular-nums text-zinc-950 focus:border-zinc-950 focus:outline-none focus:ring-1 focus:ring-zinc-950 dark:border-zinc-600 dark:bg-zinc-950 dark:text-white dark:focus:border-white dark:focus:ring-white';
    $textInputClass = 'border border-zinc-300 bg-white text-zinc-950 focus:border-zinc-950 focus:outline-none focus:ring-1 focus:ring-zinc-950 dark:border-zinc-600 dark:bg-zinc-950 dark:text-white dark:focus:border-white dark:focus:ring-white';
@endphp

<x-filament-panels::page>
    <div class="@container">
        <div
            class="mx-auto grid max-w-6xl items-start gap-4 @5xl:grid-cols-[17.5rem_minmax(0,1fr)] @5xl:gap-5"
            wire:ignore
            x-data="{
                lines: @js($this->editLines()),
                nextKey: 0,
                productQuery: '',
                productResults: [],
                productSearchOpen: false,
                deleteIndex: null,
                accounts: @js($this->accountOptions()),
                locked: @js((bool) $purchase->supplier?->is_default),
                moneyOpen: false,
                moneyMode: 'save',
                moneyAmount: 0,
                payRows: [{ accountId: '', amount: '' }],
                refundAccountId: '',
                notice: @js($this->updateError),
                saving: false,
                imeiDraft: {},
                imeiError: {},
                imeiMessages: {
                    tooLong: @js(__('IMEI must be 20 digits or fewer')),
                    duplicate: @js(__('This IMEI is already added')),
                    max: @js(__('A line can include at most 500 IMEIs')),
                    sold: @js(__('This IMEI is already sold')),
                },
                smallest(line) {
                    if (line.tracksImeis) {
                        return Array.isArray(line.imeis) ? line.imeis.length : 0
                    }

                    const main = parseInt(line.qtyMain, 10)
                    const safeMain = Number.isFinite(main) && main > 0 ? main : 0

                    if (! line.hasSubUnit) {
                        return safeMain
                    }

                    const sub = parseInt(line.qtySub, 10)
                    const safeSub = Number.isFinite(sub) && sub > 0 ? sub : 0
                    const factor = Math.max(1, parseInt(line.factor, 10) || 1)

                    return (safeMain * factor) + safeSub
                },
                lineAmount(line) {
                    const rate = parseFloat(String(line?.rate ?? '')) || 0
                    const qty = this.smallest(line)
                    const factor = Math.max(1, parseInt(String(line?.factor ?? 1), 10) || 1)
                    const raw = line?.hasSubUnit ? (rate * qty) / factor : rate * qty

                    return Math.round(Math.max(0, raw) * 100) / 100
                },
                draftTotal() {
                    return Math.round(this.lines.reduce((sum, line) => sum + this.lineAmount(line), 0) * 100) / 100
                },
                money(amount) {
                    return (Number.isFinite(amount) ? amount : 0).toFixed(2)
                },
                askDelete(index) {
                    this.deleteIndex = index
                },
                cancelDelete() {
                    this.deleteIndex = null
                },
                confirmDelete() {
                    if (this.deleteIndex === null) {
                        return
                    }

                    this.lines.splice(this.deleteIndex, 1)
                    this.deleteIndex = null
                },
                searchProducts() {
                    const query = this.productQuery.trim()

                    if (query === '') {
                        this.productResults = []
                        this.productSearchOpen = false

                        return
                    }

                    $wire.searchProducts(query).then((results) => {
                        this.productResults = Array.isArray(results) ? results : []
                        this.productSearchOpen = this.productResults.length > 0
                    })
                },
                addProduct(product) {
                    if (this.lines.length >= {{ \App\Models\Purchase::MAX_PURCHASE_LINES }}) {
                        this.notice = @js(__('A purchase can include at most 50 products.'))

                        return
                    }

                    this.nextKey += 1
                    this.lines.push({
                        id: 'new-' + this.nextKey,
                        productId: product.id,
                        name: product.name,
                        rate: product.rate,
                        mainUnitName: product.mainUnitName,
                        main_unit_name: product.main_unit_name || product.mainUnitName,
                        subUnitName: product.subUnitName,
                        qtyMain: product.qtyMain,
                        qtySub: product.qtySub,
                        factor: product.factor,
                        hasSubUnit: product.hasSubUnit,
                        hasImei: !! product.hasImei,
                        tracksImeis: !! product.tracksImeis,
                        imeis: Array.isArray(product.imeis) ? product.imeis : [],
                        soldImeis: Array.isArray(product.soldImeis) ? product.soldImeis : [],
                    })
                    this.productQuery = ''
                    this.productResults = []
                    this.productSearchOpen = false
                },
                addImeis(index, raw) {
                    const line = this.lines[index]

                    if (! line?.tracksImeis) {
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
                    line.qtyMain = line.imeis.length
                    line.qtySub = 0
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

                    if (! line?.tracksImeis || ! Array.isArray(line.imeis)) {
                        return
                    }

                    if ((line.soldImeis || []).includes(imei)) {
                        this.imeiError[index] = this.imeiMessages.sold
                        return
                    }

                    line.imeis = line.imeis.filter((value) => value !== imei)
                    this.imeiError[index] = ''
                    line.qtyMain = line.imeis.length
                    line.qtySub = 0
                },
                linePayload() {
                    return this.lines.map((line) => ({
                        purchase_detail_id: typeof line.id === 'number' ? line.id : null,
                        product_id: line.productId,
                        qty_main: line.tracksImeis ? (line.imeis || []).length : line.qtyMain,
                        qty_sub: line.qtySub,
                        rate: line.rate,
                        imeis: line.tracksImeis ? (line.imeis || []) : [],
                    }))
                },
                async updateSale() {
                    if (this.saving || this.locked) {
                        return
                    }

                    this.notice = ''
                    this.saving = true

                    const review = await $wire.reviewUpdate(this.linePayload())

                    if (! review || review.mode === 'error') {
                        this.notice = review?.message || ''
                        this.saving = false

                        return
                    }

                    if (review.mode === 'pay' || review.mode === 'refund') {
                        const firstAccount = Object.keys(this.accounts)[0] ?? ''
                        this.moneyMode = review.mode
                        this.moneyAmount = review.amount
                        this.payRows = [{ accountId: firstAccount, amount: Number(review.amount).toFixed(2) }]
                        this.refundAccountId = firstAccount
                        this.moneyOpen = true
                        this.saving = false

                        return
                    }

                    this.moneyMode = 'save'
                    await this.confirmUpdate()
                },
                addPayRow() {
                    this.payRows.push({ accountId: '', amount: '' })
                },
                async confirmUpdate() {
                    this.saving = true
                    this.notice = ''

                    const payments = this.moneyMode === 'pay'
                        ? this.payRows.map((row) => ({ account_id: row.accountId, amount: row.amount }))
                        : []
                    const message = await $wire.applyUpdate(
                        this.linePayload(),
                        payments,
                        this.moneyMode === 'refund' ? this.refundAccountId : null,
                    )

                    if (message) {
                        this.notice = message
                        this.saving = false
                    }
                },
                cancelMoney() {
                    this.moneyOpen = false
                    this.saving = false
                    this.notice = ''
                },
            }"
        >
            <aside class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-950">
                <div class="border-b border-zinc-200 px-4 py-4 @5xl:px-5 dark:border-zinc-700">
                    <p class="text-xs font-medium tracking-wide text-zinc-500 uppercase">Bill {{ $purchase->bill_no }}</p>
                    <h2 class="mt-1 text-base font-semibold break-words text-zinc-950 dark:text-white">{{ $purchase->supplier?->name ?? '—' }}</h2>
                    <p class="mt-0.5 text-sm text-zinc-500">{{ $purchase->date?->format('d M Y') }}</p>
                </div>
                <dl class="grid grid-cols-2 gap-px bg-zinc-100 @md:grid-cols-4 @5xl:grid-cols-1 @5xl:gap-0 @5xl:divide-y @5xl:divide-zinc-100 @5xl:bg-transparent dark:bg-zinc-800 dark:@5xl:divide-zinc-800 dark:@5xl:bg-transparent">
                    @foreach ([
                        'Payable' => $money((float) $purchase->payable),
                        'Paid' => $money((float) $purchase->paid),
                        'Due' => $money((float) $purchase->due),
                    ] as $label => $value)
                        <div class="bg-white px-4 py-3 dark:bg-zinc-950 @5xl:flex @5xl:items-center @5xl:justify-between @5xl:px-5">
                            <dt class="text-xs text-zinc-500 @5xl:text-sm">{{ __($label) }}</dt>
                            <dd class="mt-1 font-medium text-zinc-950 tabular-nums dark:text-white @5xl:mt-0">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="border-t border-zinc-200 bg-zinc-950 px-4 py-4 text-white @5xl:px-5 dark:border-zinc-700 dark:bg-white dark:text-zinc-950">
                    <p class="text-xs font-medium tracking-wide uppercase opacity-70">{{ __('Draft total') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums" x-text="money(draftTotal())">0.00</p>
                </div>
            </aside>

            <section class="min-w-0 overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-950">
                <header class="flex flex-col gap-3 border-b border-zinc-200 px-4 py-4 @md:flex-row @md:items-center @md:justify-between @5xl:px-5 dark:border-zinc-700">
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Purchase lines') }}</h2>
                        <p class="mt-0.5 text-sm text-zinc-500">{{ __('Change the rate or units, add a product, or delete a line.') }}</p>
                    </div>
                    <a
                        href="{{ \App\Filament\Pages\ManagePurchases::getUrl() }}"
                        class="shrink-0 text-sm font-medium text-zinc-950 underline decoration-zinc-300 underline-offset-4 hover:decoration-zinc-950 dark:text-white dark:decoration-zinc-600 dark:hover:decoration-white"
                    >
                        {{ __('Back to purchases') }}
                    </a>
                </header>

                <div class="relative border-b border-zinc-200 px-4 py-4 @5xl:px-5 dark:border-zinc-700" x-on:click.outside="productSearchOpen = false">
                    <label class="mb-1 block text-xs font-medium tracking-wide text-zinc-500 uppercase" for="sale-edit-product-search">{{ __('Add product') }}</label>
                    <input
                        id="sale-edit-product-search"
                        type="text"
                        class="{{ $textInputClass }} min-h-11 w-full px-3 text-sm"
                        placeholder="{{ __('Start to write a product name...') }}"
                        autocomplete="off"
                        x-model="productQuery"
                        x-on:input.debounce.250ms="searchProducts()"
                        x-on:focus="productSearchOpen = productResults.length > 0"
                        x-on:keydown.escape="productSearchOpen = false"
                        x-on:keydown.enter.prevent="productResults[0] && addProduct(productResults[0])"
                    />
                    <ul
                        x-show="productSearchOpen"
                        x-cloak
                        class="absolute z-30 mt-1 max-h-60 w-[calc(100%-2rem)] overflow-auto rounded-md border border-zinc-200 bg-white py-1 shadow-lg @5xl:w-[calc(100%-2.5rem)] dark:border-zinc-700 dark:bg-zinc-950"
                        role="listbox"
                    >
                        <template x-for="product in productResults" :key="product.id">
                            <li>
                                <button
                                    type="button"
                                    class="block w-full px-3 py-2 text-left text-sm text-zinc-950 hover:bg-zinc-100 dark:text-white dark:hover:bg-zinc-900"
                                    role="option"
                                    x-text="product.label"
                                    x-on:click="addProduct(product)"
                                ></button>
                            </li>
                        </template>
                    </ul>
                </div>

                <div class="divide-y divide-zinc-100 @3xl:hidden dark:divide-zinc-800">
                    <template x-for="(line, index) in lines" :key="line.id">
                        <article class="space-y-4 px-4 py-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs text-zinc-500 tabular-nums" x-text="index + 1"></p>
                                    <h3 class="text-base font-semibold break-words text-zinc-950 dark:text-white" x-text="line.name"></h3>
                                </div>
                                <button
                                    type="button"
                                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-md text-zinc-500 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/40 dark:hover:text-red-400"
                                    x-on:click="askDelete(index)"
                                    aria-label="{{ __('Delete') }}"
                                >
                                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                    </svg>
                                </button>
                            </div>
                            <div x-show="line.tracksImeis" x-cloak>
                                @include('filament.pages.add-purchase-imei-tags')
                            </div>
                            <div class="grid gap-3" x-show="! line.tracksImeis" :class="line.hasSubUnit ? 'grid-cols-2' : 'max-w-36'">
                                <label class="block min-w-0">
                                    <span class="mb-1 block text-[11px] font-medium tracking-wide text-zinc-500 uppercase" x-text="line.mainUnitName"></span>
                                    <input type="number" min="0" max="999999" step="1" inputmode="numeric" class="{{ $inputClass }} min-h-11 w-full px-2 text-base" x-model.number="line.qtyMain" />
                                </label>
                                <label class="block min-w-0" x-show="line.hasSubUnit" x-cloak>
                                    <span class="mb-1 block text-[11px] font-medium tracking-wide text-zinc-500 uppercase" x-text="line.subUnitName"></span>
                                    <input type="number" min="0" max="999999" step="1" inputmode="numeric" class="{{ $inputClass }} min-h-11 w-full px-2 text-base" x-model.number="line.qtySub" />
                                </label>
                            </div>
                            <label class="block max-w-40">
                                <span class="mb-1 block text-[11px] font-medium tracking-wide text-zinc-500 uppercase">{{ __('Purchase rate') }}</span>
                                <input type="number" min="0" max="9999999999.99" step="0.01" inputmode="decimal" class="{{ $inputClass }} min-h-11 w-full px-3 text-base" x-model="line.rate" />
                            </label>
                            <div class="flex items-center justify-between gap-3 border-t border-zinc-100 pt-3 text-sm dark:border-zinc-800">
                                <p class="text-zinc-500">{{ __('Amount') }}</p>
                                <p class="font-semibold text-zinc-950 tabular-nums dark:text-white" x-text="money(lineAmount(line))"></p>
                            </div>
                        </article>
                    </template>
                    <p x-show="lines.length === 0" x-cloak class="px-4 py-10 text-center text-sm text-zinc-500">
                        {{ __('Every product was removed.') }}
                    </p>
                </div>

                <div class="hidden overflow-x-auto @3xl:block">
                    <table class="w-full text-sm">
                        <thead class="bg-zinc-50 text-left text-xs font-medium tracking-wide text-zinc-500 uppercase dark:bg-zinc-900">
                            <tr>
                                <th class="px-3 py-3 font-medium whitespace-normal">{{ __('No.') }}</th>
                                <th class="px-3 py-3 font-medium whitespace-normal">{{ __('Product') }}</th>
                                <th class="px-3 py-3 font-medium whitespace-normal">{{ __('Quantity') }}</th>
                                <th class="px-3 py-3 text-end font-medium whitespace-normal">{{ __('Purchase rate') }}</th>
                                <th class="px-3 py-3 text-end font-medium whitespace-normal">{{ __('Amount') }}</th>
                                <th class="px-3 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            <template x-for="(line, index) in lines" :key="line.id">
                                <tr>
                                    <td class="px-3 py-3 align-middle text-zinc-500 tabular-nums" x-text="index + 1"></td>
                                    <td class="px-3 py-3 align-middle font-medium break-words text-zinc-950 dark:text-white" x-text="line.name"></td>
                                    <td class="px-3 py-3 align-middle">
                                        <div x-show="line.tracksImeis" x-cloak>
                                            @include('filament.pages.add-purchase-imei-tags')
                                        </div>
                                        <div class="flex items-end gap-2" x-show="! line.tracksImeis">
                                            <label class="block">
                                                <span class="mb-1 block text-[10px] font-medium tracking-wide text-zinc-500 uppercase" x-text="line.mainUnitName"></span>
                                                <input type="number" min="0" max="999999" step="1" inputmode="numeric" class="{{ $inputClass }} w-16 px-2 py-1.5 text-sm" x-model.number="line.qtyMain" />
                                            </label>
                                            <label class="block" x-show="line.hasSubUnit" x-cloak>
                                                <span class="mb-1 block text-[10px] font-medium tracking-wide text-zinc-500 uppercase" x-text="line.subUnitName"></span>
                                                <input type="number" min="0" max="999999" step="1" inputmode="numeric" class="{{ $inputClass }} w-16 px-2 py-1.5 text-sm" x-model.number="line.qtySub" />
                                            </label>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 align-middle">
                                        <input type="number" min="0" max="9999999999.99" step="0.01" inputmode="decimal" class="{{ $inputClass }} ms-auto block w-28 px-2 py-1.5 text-sm" x-model="line.rate" aria-label="{{ __('Purchase rate') }}" />
                                    </td>
                                    <td class="px-3 py-3 text-end align-middle font-medium text-zinc-950 tabular-nums dark:text-white" x-text="money(lineAmount(line))"></td>
                                    <td class="px-3 py-3 text-end align-middle">
                                        <button
                                            type="button"
                                            class="inline-flex size-9 items-center justify-center rounded-md text-zinc-500 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/40 dark:hover:text-red-400"
                                            x-on:click="askDelete(index)"
                                            aria-label="{{ __('Delete') }}"
                                        >
                                            <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="lines.length === 0" x-cloak>
                                <td colspan="6" class="px-3 py-10 text-center text-sm text-zinc-500">
                                    {{ __('Every product was removed.') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="flex flex-col gap-4 border-t border-zinc-200 px-4 py-4 @md:flex-row @md:items-center @md:justify-end @5xl:px-5 dark:border-zinc-700">
                    <p x-show="notice && ! moneyOpen" x-cloak class="text-sm text-red-600 @md:me-auto dark:text-red-400" x-text="notice"></p>
                    <button
                        type="button"
                        class="inline-flex min-h-11 w-full items-center justify-center bg-zinc-950 px-5 text-sm font-semibold text-white @md:w-auto disabled:opacity-60 dark:bg-white dark:text-zinc-950"
                        x-on:click="updateSale()"
                        x-bind:disabled="saving || locked"
                    >
                        {{ __('Update') }}
                    </button>
                </footer>
            </section>

            <div
                x-show="deleteIndex !== null"
                x-cloak
                class="fixed inset-0 z-50 flex items-end justify-center bg-zinc-950/50 p-4 sm:items-center"
                x-on:keydown.escape.window="cancelDelete()"
            >
                <div class="w-full max-w-sm overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-950" x-on:click.outside="cancelDelete()">
                    <div class="px-5 py-6 text-center">
                        <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Are you sure?') }}</h2>
                    </div>
                    <div class="flex flex-col-reverse gap-3 border-t border-zinc-200 px-5 py-4 sm:flex-row sm:justify-end dark:border-zinc-700">
                        <button type="button" class="min-h-11 px-4 text-sm font-semibold text-zinc-500" x-on:click="cancelDelete()">{{ __('Cancel') }}</button>
                        <button
                            type="button"
                            class="inline-flex min-h-11 items-center justify-center bg-red-600 px-5 text-sm font-semibold text-white"
                            x-on:click="confirmDelete()"
                        >
                            {{ __('Delete') }}
                        </button>
                    </div>
                </div>
            </div>

            <div
                x-show="moneyOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-end justify-center bg-zinc-950/50 p-4 sm:items-center"
                x-on:keydown.escape.window="cancelMoney()"
            >
                <div class="w-full max-w-md overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-950" x-on:click.outside="cancelMoney()">
                    <div class="space-y-4 px-5 py-5">
                        <h2 class="text-base font-semibold text-zinc-950 dark:text-white" x-text="moneyMode === 'refund' ? '{{ __('Refund') }}' : '{{ __('Pay') }}'"></h2>
                        <p class="text-2xl font-semibold text-zinc-950 tabular-nums dark:text-white" x-text="money(Number(moneyAmount))"></p>
                        <div x-show="moneyMode === 'pay'" class="space-y-3">
                            <template x-for="(row, index) in payRows" :key="index">
                                <div class="grid grid-cols-[minmax(0,1fr)_7rem] gap-2">
                                    <select class="{{ $textInputClass }} min-h-11 w-full px-3 text-sm" x-model="row.accountId">
                                        <option value="">{{ __('Account') }}</option>
                                        <template x-for="(name, id) in accounts" :key="id">
                                            <option :value="id" x-text="name"></option>
                                        </template>
                                    </select>
                                    <input type="number" min="0" max="9999999999.99" step="0.01" inputmode="decimal" class="{{ $inputClass }} min-h-11 w-full px-2 text-sm" x-model="row.amount" aria-label="{{ __('Amount') }}" />
                                </div>
                            </template>
                            <button type="button" class="text-sm font-medium text-zinc-950 underline decoration-zinc-300 underline-offset-4 dark:text-white dark:decoration-zinc-600" x-on:click="addPayRow()">{{ __('Add account') }}</button>
                        </div>
                        <div x-show="moneyMode === 'refund'">
                            <label class="block">
                                <span class="mb-1 block text-xs font-medium tracking-wide text-zinc-500 uppercase">{{ __('Account') }}</span>
                                <select class="{{ $textInputClass }} min-h-11 w-full px-3 text-sm" x-model="refundAccountId">
                                    <option value="">{{ __('Account') }}</option>
                                    <template x-for="(name, id) in accounts" :key="id">
                                        <option :value="id" x-text="name"></option>
                                    </template>
                                </select>
                            </label>
                        </div>
                        <p x-show="notice" x-cloak class="text-sm text-red-600 dark:text-red-400" x-text="notice"></p>
                    </div>
                    <div class="flex flex-col-reverse gap-3 border-t border-zinc-200 px-5 py-4 sm:flex-row sm:justify-end dark:border-zinc-700">
                        <button type="button" class="min-h-11 px-4 text-sm font-semibold text-zinc-500" x-on:click="cancelMoney()">{{ __('Cancel') }}</button>
                        <button
                            type="button"
                            class="inline-flex min-h-11 items-center justify-center bg-zinc-950 px-5 text-sm font-semibold text-white disabled:opacity-60 dark:bg-white dark:text-zinc-950"
                            x-on:click="confirmUpdate()"
                            x-bind:disabled="saving"
                        >
                            {{ __('Confirm') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
