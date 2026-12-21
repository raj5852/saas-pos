@php
    $order = $this->order;
    $money = fn (float $amount): string => number_format($amount, 2);
    $inputClass = 'border border-zinc-300 bg-white text-center tabular-nums text-zinc-950 focus:border-zinc-950 focus:outline-none focus:ring-1 focus:ring-zinc-950 dark:border-zinc-600 dark:bg-zinc-950 dark:text-white dark:focus:border-white dark:focus:ring-white';
@endphp

<x-filament-panels::page>
    <div class="@container">
        <div
            class="mx-auto grid max-w-6xl items-start gap-4 @5xl:grid-cols-[17.5rem_minmax(0,1fr)] @5xl:gap-5"
            x-data="{
            lines: @js($this->returnLines()),
            notice: '',
            open: false,
            refundCash: false,
            cash: '0.00',
            cashEdited: false,
            saving: false,
            accountId: @js((string) (array_key_first($this->accountOptions()) ?? '')),
            due: @js((float) $order->due),
            discountShare: @js($order->chargedShare()),
            isWalkIn: @js((bool) $order->customer?->is_default),
            accounts: @js($this->accountOptions()),
                smallest(line) {
                    if (line.hasImei) {
                        return Math.min((line.selectedImeis || []).length, line.ordered)
                    }

                    const main = parseInt(line.qtyMain, 10)
                    const safeMain = Number.isFinite(main) && main > 0 ? main : 0

                    if (! line.hasSubUnit) {
                        return Math.min(safeMain, line.ordered)
                    }

                    const sub = parseInt(line.qtySub, 10)
                    const safeSub = Number.isFinite(sub) && sub > 0 ? sub : 0
                    const factor = Math.max(1, parseInt(line.factor, 10) || 1)

                    return Math.min((safeMain * factor) + safeSub, line.ordered)
                },
                toggleReturnImei(line, imei) {
                    if (! Array.isArray(line.selectedImeis)) {
                        line.selectedImeis = []
                    }

                    if (line.selectedImeis.includes(imei)) {
                        line.selectedImeis = line.selectedImeis.filter((value) => value !== imei)
                    } else {
                        line.selectedImeis.push(imei)
                    }

                    line.qtyMain = line.selectedImeis.length
                    line.qtySub = 0

                    if (this.open && ! this.cashEdited) {
                        this.cash = this.money(this.refundable())
                    }
                },
                normalize(line) {
                    if (line.hasImei) {
                        line.qtyMain = (line.selectedImeis || []).length
                        line.qtySub = 0

                        if (this.open && ! this.cashEdited) {
                            this.cash = this.money(this.refundable())
                        }

                        return
                    }

                    const total = this.smallest(line)

                    if (! line.hasSubUnit) {
                        line.qtyMain = total
                        line.qtySub = 0

                        return
                    }

                    const factor = Math.max(1, parseInt(line.factor, 10) || 1)
                line.qtyMain = Math.floor(total / factor)
                line.qtySub = total % factor

                if (this.open && ! this.cashEdited) {
                    this.cash = this.money(this.refundable())
                }
            },
                lineAmount(line) {
                    const qty = this.smallest(line)

                    if (qty < 1) {
                        return 0
                    }

                    const shelf = line.hasSubUnit
                        ? line.unitPrice * qty / Math.max(1, parseInt(line.factor, 10) || 1)
                        : line.unitPrice * qty

                    return Math.round(shelf * this.discountShare * 100) / 100
                },
                total() {
                    return Math.round(this.lines.reduce((sum, line) => sum + this.lineAmount(line), 0) * 100) / 100
                },
                money(amount) {
                    return amount.toFixed(2)
                },
            remove(index) {
                this.lines.splice(index, 1)

                if (this.open && ! this.cashEdited) {
                    this.cash = this.money(this.refundable())
                }
            },
            refundable() {
                return Math.max(0, Math.round((this.total() - this.due) * 100) / 100)
            },
            cashValue() {
                if (! this.refundCash) {
                    return 0
                }

                const amount = parseFloat(this.cash)

                return Number.isFinite(amount) && amount > 0 ? amount : 0
            },
            advance() {
                return Math.max(0, Math.round((this.refundable() - this.cashValue()) * 100) / 100)
            },
            openRefund() {
                this.notice = ''
                this.cashEdited = false
                this.saving = false
                this.refundCash = this.isWalkIn
                this.cash = this.money(this.refundable())
                this.open = true
            },
            async save() {
                if (this.saving) {
                    return
                }

                this.saving = true

                const lines = this.lines
                    .map((line) => ({
                        order_detail_id: line.id,
                        main_sub_qty: this.smallest(line),
                        imeis: line.hasImei ? (line.selectedImeis || []) : [],
                    }))
                    .filter((line) => line.main_sub_qty > 0)

                try {
                    await $wire.submitReturn(lines, this.refundCash, this.refundCash ? String(this.cash) : '0', this.accountId)

                    if ($wire.returnError) {
                        this.saving = false
                    }
                } catch (error) {
                    this.saving = false
                }
            },
            }"
        >
            <aside class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-950">
                <div class="border-b border-zinc-200 px-4 py-4 @5xl:px-5 dark:border-zinc-700">
                    <p class="text-xs font-medium tracking-wide text-zinc-500 uppercase">Invoice {{ $order->invoice_no }}</p>
                    <h2 class="mt-1 text-base font-semibold break-words text-zinc-950 dark:text-white">{{ $order->customer?->name ?? '—' }}</h2>
                    <p class="mt-0.5 text-sm text-zinc-500">{{ $order->date?->format('d M Y') }}</p>
                </div>
                <dl class="grid grid-cols-2 gap-px bg-zinc-100 @md:grid-cols-4 @5xl:grid-cols-1 @5xl:gap-0 @5xl:divide-y @5xl:divide-zinc-100 @5xl:bg-transparent dark:bg-zinc-800 dark:@5xl:divide-zinc-800 dark:@5xl:bg-transparent">
                    @foreach ([
                        'Discount' => $money((float) $order->discount_amount),
                        'Receivable' => $money((float) $order->receivable),
                        'Paid' => $money((float) $order->paid),
                        'Due' => $money((float) $order->due),
                    ] as $label => $value)
                        <div class="bg-white px-4 py-3 dark:bg-zinc-950 @5xl:flex @5xl:items-center @5xl:justify-between @5xl:px-5">
                            <dt class="text-xs text-zinc-500 @5xl:text-sm">{{ __($label) }}</dt>
                            <dd class="mt-1 font-medium text-zinc-950 tabular-nums dark:text-white @5xl:mt-0">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="border-t border-zinc-200 bg-zinc-950 px-4 py-4 text-white @5xl:px-5 dark:border-zinc-700 dark:bg-white dark:text-zinc-950">
                    <p class="text-xs font-medium tracking-wide uppercase opacity-70">{{ __('This return') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums" x-text="money(total())"></p>
                </div>
            </aside>

            <section class="min-w-0 overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-950">
                <header class="flex flex-col gap-3 border-b border-zinc-200 px-4 py-4 @md:flex-row @md:items-center @md:justify-between @5xl:px-5 dark:border-zinc-700">
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Products to return') }}</h2>
                        <p class="mt-0.5 text-sm text-zinc-500">{{ __('Change the quantity, or remove a line you are keeping.') }}</p>
                    </div>
                    <a
                        href="{{ \App\Filament\Pages\Sales::getUrl() }}"
                        class="shrink-0 text-sm font-medium text-zinc-950 underline decoration-zinc-300 underline-offset-4 hover:decoration-zinc-950 dark:text-white dark:decoration-zinc-600 dark:hover:decoration-white"
                    >
                        {{ __('Back to sales') }}
                    </a>
                </header>

                <div class="divide-y divide-zinc-100 @3xl:hidden dark:divide-zinc-800">
                    <template x-for="(line, index) in lines" :key="line.id">
                        <article class="space-y-4 px-4 py-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs text-zinc-500 tabular-nums" x-text="index + 1"></p>
                                    <h3 class="text-base font-semibold break-words text-zinc-950 dark:text-white" x-text="line.name"></h3>
                                    <p class="mt-1 text-sm break-words text-zinc-500">
                                        {{ __('Ordered') }}
                                        <span class="text-zinc-700 dark:text-zinc-300" x-text="line.qtyText"></span>
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    class="inline-flex min-h-11 shrink-0 items-center rounded-md border border-amber-300 bg-amber-50 px-3 text-xs font-semibold tracking-wide text-amber-950 uppercase shadow-sm transition hover:border-amber-400 hover:bg-amber-100 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-100 dark:hover:border-amber-600 dark:hover:bg-amber-950"
                                    x-on:click="remove(index)"
                                >
                                    {{ __('No return') }}
                                </button>
                            </div>

                            <div x-show="line.hasImei" x-cloak>
                                @include('filament.pages.sale-return-imei-tags')
                            </div>
                            <div class="grid gap-3" x-show="! line.hasImei" :class="line.hasSubUnit ? 'grid-cols-2' : 'max-w-36'">
                                <label class="block min-w-0">
                                    <span class="mb-1 block text-[11px] font-medium tracking-wide text-zinc-500 uppercase" x-text="line.mainUnitName"></span>
                                    <input type="number" min="0" step="1" inputmode="numeric" class="{{ $inputClass }} min-h-11 w-full px-2 text-base" x-model.number="line.qtyMain" x-on:blur="normalize(line)" />
                                </label>
                                <label class="block min-w-0" x-show="line.hasSubUnit" x-cloak>
                                    <span class="mb-1 block text-[11px] font-medium tracking-wide text-zinc-500 uppercase" x-text="line.subUnitName"></span>
                                    <input type="number" min="0" step="1" inputmode="numeric" class="{{ $inputClass }} min-h-11 w-full px-2 text-base" x-model.number="line.qtySub" x-on:blur="normalize(line)" />
                                </label>
                            </div>

                            <div class="flex items-center justify-between gap-3 border-t border-zinc-100 pt-3 text-sm dark:border-zinc-800">
                                <p class="text-zinc-500">
                                    {{ __('Unit price') }}
                                    <span class="font-medium text-zinc-950 tabular-nums dark:text-white" x-text="money(line.unitPrice)"></span>
                                </p>
                                <p class="font-semibold text-zinc-950 tabular-nums dark:text-white" x-text="money(lineAmount(line))"></p>
                            </div>
                        </article>
                    </template>
                    <p x-show="lines.length === 0" x-cloak class="px-4 py-10 text-center text-sm text-zinc-500">
                        {{ __('Every line was removed. Nothing will be returned.') }}
                    </p>
                </div>

                <div class="hidden overflow-x-auto @3xl:block">
                    <table class="w-full text-sm">
                        <thead class="bg-zinc-50 text-left text-xs font-medium tracking-wide text-zinc-500 uppercase dark:bg-zinc-900">
                            <tr>
                                <th class="px-3 py-3 font-medium whitespace-normal">{{ __('No.') }}</th>
                                <th class="px-3 py-3 font-medium whitespace-normal">{{ __('Product') }}</th>
                                <th class="px-3 py-3 text-end font-medium whitespace-normal">{{ __('Unit price') }}</th>
                                <th class="px-3 py-3 font-medium whitespace-normal">{{ __('Ordered') }}</th>
                                <th class="px-3 py-3 font-medium whitespace-normal">{{ __('Return') }}</th>
                                <th class="px-3 py-3 text-end font-medium whitespace-normal">{{ __('Amount') }}</th>
                                <th class="px-3 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            <template x-for="(line, index) in lines" :key="line.id">
                                <tr>
                                    <td class="px-3 py-3 align-top text-zinc-500 tabular-nums" x-text="index + 1"></td>
                                    <td class="px-3 py-3 align-top font-medium break-words text-zinc-950 dark:text-white" x-text="line.name"></td>
                                    <td class="px-3 py-3 text-end align-top text-zinc-950 tabular-nums dark:text-white" x-text="money(line.unitPrice)"></td>
                                    <td class="px-3 py-3 align-top break-words text-zinc-700 dark:text-zinc-300" x-text="line.qtyText"></td>
                                    <td class="px-3 py-3 align-top">
                                        <div x-show="line.hasImei" x-cloak>
                                            @include('filament.pages.sale-return-imei-tags')
                                        </div>
                                        <div class="flex items-end gap-2" x-show="! line.hasImei">
                                            <label class="block">
                                                <span class="mb-1 block text-[10px] font-medium tracking-wide text-zinc-500 uppercase" x-text="line.mainUnitName"></span>
                                                <input type="number" min="0" step="1" inputmode="numeric" class="{{ $inputClass }} w-16 px-2 py-1.5 text-sm" x-model.number="line.qtyMain" x-on:blur="normalize(line)" />
                                            </label>
                                            <label class="block" x-show="line.hasSubUnit" x-cloak>
                                                <span class="mb-1 block text-[10px] font-medium tracking-wide text-zinc-500 uppercase" x-text="line.subUnitName"></span>
                                                <input type="number" min="0" step="1" inputmode="numeric" class="{{ $inputClass }} w-16 px-2 py-1.5 text-sm" x-model.number="line.qtySub" x-on:blur="normalize(line)" />
                                            </label>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 text-end align-top font-medium text-zinc-950 tabular-nums dark:text-white" x-text="money(lineAmount(line))"></td>
                                    <td class="px-3 py-3 text-end align-top">
                                        <button
                                            type="button"
                                            class="inline-flex items-center rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold tracking-wide text-amber-950 uppercase shadow-sm transition hover:border-amber-400 hover:bg-amber-100 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-100 dark:hover:border-amber-600 dark:hover:bg-amber-950"
                                            x-on:click="remove(index)"
                                        >
                                            {{ __('No return') }}
                                        </button>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="lines.length === 0" x-cloak>
                                <td colspan="7" class="px-3 py-10 text-center text-sm text-zinc-500">
                                    {{ __('Every line was removed. Nothing will be returned.') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="flex flex-col gap-4 border-t border-zinc-200 px-4 py-4 @md:flex-row @md:items-center @md:justify-between @5xl:px-5 dark:border-zinc-700">
                    <p class="text-sm text-zinc-500" x-show="notice" x-cloak x-text="notice"></p>
                    <div class="flex w-full flex-col gap-3 @md:ms-auto @md:w-auto @md:flex-row @md:items-center">
                        <div class="flex items-baseline justify-between gap-4 @md:block @md:text-end">
                            <p class="text-xs font-medium tracking-wide text-zinc-500 uppercase">{{ __('Return total') }}</p>
                            <p class="text-lg font-semibold text-zinc-950 tabular-nums dark:text-white" x-text="money(total())"></p>
                        </div>
                        <button
                            type="button"
                            class="inline-flex min-h-11 w-full items-center justify-center bg-zinc-950 px-5 text-sm font-semibold text-white @md:w-auto dark:bg-white dark:text-zinc-950"
                            x-on:click="openRefund()"
                        >
                            {{ __('Return product') }}
                        </button>
                    </div>
                </footer>
            </section>

            <div
                x-show="open"
                x-cloak
                class="fixed inset-0 z-50 flex items-end justify-center bg-zinc-950/50 p-4 sm:items-center"
                x-on:keydown.escape.window="open = false"
            >
                <div class="w-full max-w-md overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-950" x-on:click.outside="open = false">
                    <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                        <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Return the money') }}</h2>
                        <p class="mt-1 text-sm text-zinc-500">{{ __('Paid money that is not handed back stays as customer advance.') }}</p>
                    </div>
                    <div class="space-y-4 px-5 py-4">
                        <label class="flex items-start gap-3 text-sm text-zinc-950 dark:text-white">
                            <input type="checkbox" class="mt-0.5" x-model="refundCash" x-on:change="if (refundCash && ! cashEdited) cash = money(refundable())" />
                            <span>{{ __('Do you want to return money also?') }}</span>
                        </label>
                        <div x-show="refundCash" x-cloak class="grid gap-3 sm:grid-cols-2">
                            <label class="block">
                                <span class="mb-1 block text-xs font-medium tracking-wide text-zinc-500 uppercase">{{ __('Cash') }}</span>
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    inputmode="decimal"
                                    class="{{ $inputClass }} min-h-11 w-full px-3 text-base"
                                    x-model="cash"
                                    x-on:input="cashEdited = true"
                                />
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-medium tracking-wide text-zinc-500 uppercase">{{ __('Account') }}</span>
                                <select class="{{ $inputClass }} min-h-11 w-full px-3 text-start text-base" x-model="accountId">
                                    <option value="">{{ __('Select') }}</option>
                                    <template x-for="(name, id) in accounts" :key="id">
                                        <option :value="id" x-text="name"></option>
                                    </template>
                                </select>
                            </label>
                        </div>
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="text-zinc-500">{{ __('Stays as advance') }}</span>
                            <span class="font-semibold text-zinc-950 tabular-nums dark:text-white" x-text="money(advance())"></span>
                        </div>
                        <p class="text-sm text-red-600" x-show="$wire.returnError" x-cloak x-text="$wire.returnError"></p>
                    </div>
                    <div class="flex flex-col-reverse gap-3 border-t border-zinc-200 px-5 py-4 sm:flex-row sm:justify-end dark:border-zinc-700">
                        <button type="button" class="min-h-11 px-4 text-sm font-semibold text-zinc-500" x-on:click="open = false">{{ __('Cancel') }}</button>
                        <button
                            type="button"
                            class="inline-flex min-h-11 items-center justify-center bg-zinc-950 px-5 text-sm font-semibold text-white disabled:opacity-50 dark:bg-white dark:text-zinc-950"
                            x-bind:disabled="saving"
                            x-on:click="save()"
                        >
                            {{ __('Save return') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
