<x-filament-panels::page>
    <style>
        #print-barcode-designer {
            --barcode-font-size: 10px;
        }

        .barcode-label-name,
        .barcode-label-price {
            font-size: var(--barcode-font-size);
        }

        .barcode-label-code {
            font-size: max(8px, calc(var(--barcode-font-size) - 2px));
        }

        .barcode-label {
            box-sizing: border-box;
            display: flex;
            width: var(--label-width);
            height: var(--label-height);
            flex-direction: column;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .barcode-label svg {
            width: 100%;
            height: auto;
            max-height: 55%;
        }
    </style>

    <script>
        window.printBarcodeDesigner = function () {
            return {
                heightInput: '28',
                fontInput: '10',
                height: 28,
                fontSize: 10,
                heightError: '',
                fontError: '',
                heightErrorMessage: @js(__('Barcode height must be a whole number from 16 to 80.')),
                fontErrorMessage: @js(__('Font size must be a whole number from 8 to 24.')),
                commitHeight() {
                    const value = String(this.heightInput).trim()

                    if (!/^\d+$/.test(value) || Number(value) < 16 || Number(value) > 80) {
                        this.heightError = this.heightErrorMessage
                        return
                    }

                    this.heightError = ''
                    this.height = Number(value)
                },
                commitFont() {
                    const value = String(this.fontInput).trim()

                    if (!/^\d+$/.test(value) || Number(value) < 8 || Number(value) > 24) {
                        this.fontError = this.fontErrorMessage
                        return
                    }

                    this.fontError = ''
                    this.fontSize = Number(value)
                },
                apply() {
                    this.$el.style.setProperty('--barcode-font-size', this.fontSize + 'px')
                    window.__printBarcodeHeight = this.height
                    window.drawPrintBarcodes?.()
                },
            }
        }
    </script>

    <div
        id="print-barcode-designer"
        class="grid min-w-0 max-w-full items-start gap-4 xl:grid-cols-[minmax(0,1fr)_20rem]"
        style="--label-width: {{ $this->labelWidth() }}; --label-height: {{ $this->labelHeight() }};"
        x-data="printBarcodeDesigner()"
        x-effect="apply()"
    >
        <div class="min-w-0 space-y-4">
            <section class="barcode-no-print rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <label class="block max-w-xl text-sm">
                    <span class="mb-1 block font-medium text-gray-700 dark:text-gray-200">{{ __('Paper size') }}</span>
                    <select
                        wire:model.live="paper"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base sm:text-sm dark:border-white/10 dark:bg-gray-950"
                    >
                        @foreach ($this->paperChoices() as $group => $options)
                            <optgroup label="{{ __($group) }}">
                                @foreach ($options as $value => $option)
                                    <option value="{{ $value }}">{{ __($option['label']) }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </label>
            </section>

            <section class="barcode-no-print rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ __('Label design') }}</h2>

                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm text-gray-700 dark:text-gray-200">
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" wire:model.live="showName" class="rounded border-gray-300 accent-brand">
                        {{ __('Product name') }}
                    </label>
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" wire:model.live="showBarcode" class="rounded border-gray-300 accent-brand">
                        {{ __('Barcode') }}
                    </label>
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" wire:model.live="showCode" class="rounded border-gray-300 accent-brand">
                        {{ __('Barcode number') }}
                    </label>
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" wire:model.live="showPrice" class="rounded border-gray-300 accent-brand">
                        {{ __('Price') }}
                    </label>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2" wire:ignore>
                    <label class="text-sm">
                        <span class="mb-1 block text-gray-600 dark:text-gray-300">{{ __('Barcode height') }}</span>
                        <input
                            type="number"
                            min="16"
                            max="80"
                            inputmode="numeric"
                            x-model="heightInput"
                            x-on:input="commitHeight()"
                            :aria-invalid="heightError !== ''"
                            :class="heightError ? 'border-red-500' : 'border-gray-300 dark:border-white/10'"
                            class="w-full rounded-lg border px-3 py-2 text-base sm:text-sm dark:bg-gray-950"
                        >
                        <p class="mt-1 text-xs text-red-600" x-show="heightError" x-text="heightError"></p>
                    </label>
                    <label class="text-sm">
                        <span class="mb-1 block text-gray-600 dark:text-gray-300">{{ __('Font size') }}</span>
                        <input
                            type="number"
                            min="8"
                            max="24"
                            inputmode="numeric"
                            x-model="fontInput"
                            x-on:input="commitFont()"
                            :aria-invalid="fontError !== ''"
                            :class="fontError ? 'border-red-500' : 'border-gray-300 dark:border-white/10'"
                            class="w-full rounded-lg border px-3 py-2 text-base sm:text-sm dark:bg-gray-950"
                        >
                        <p class="mt-1 text-xs text-red-600" x-show="fontError" x-text="fontError"></p>
                    </label>
                </div>
            </section>

            <section class="barcode-no-print relative z-20 rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <label class="relative block text-sm">
                    <span class="mb-1 block font-medium text-gray-700 dark:text-gray-200">{{ __('Product') }}</span>
                    <input
                        type="text"
                        wire:model.live="productSearch"
                        wire:keydown.enter.prevent="addFirstResult"
                        placeholder="{{ __('Scan or search by code or name') }}"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-base sm:text-sm dark:border-white/10 dark:bg-gray-950"
                    >
                    @if (trim($productSearch) !== '')
                        <div class="absolute z-20 mt-1 w-full overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg dark:border-white/10 dark:bg-gray-950">
                            @forelse ($this->productResults() as $product)
                                <button
                                    type="button"
                                    wire:click="addProduct({{ $product->id }})"
                                    class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-gray-50 dark:hover:bg-white/5"
                                >
                                    <span class="min-w-0 truncate">{{ $product->product_name }}</span>
                                    <span class="shrink-0 font-mono text-xs text-gray-500">{{ $product->product_code }}</span>
                                </button>
                            @empty
                                <p class="px-3 py-2 text-sm text-gray-500">{{ __('No product found') }}</p>
                            @endforelse
                        </div>
                    @endif
                </label>
            </section>

            <section class="barcode-no-print rounded-xl border border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900">
                <div class="flex flex-col gap-3 border-b border-gray-100 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-white/10">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-800 dark:text-gray-100">
                        {{ __('Selected products') }}
                        <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-brand px-1.5 text-xs text-white">{{ count($lines) }}</span>
                    </h2>
                    <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                        <button type="button" wire:click="resetLines" class="rounded-lg border border-red-200 px-3 py-2 text-sm text-red-600 hover:bg-red-50 sm:py-1.5">{{ __('Reset') }}</button>
                        <button
                            type="button"
                            onclick="window.openBarcodePrint()"
                            @disabled($lines === [])
                            @class([
                                'rounded-lg bg-brand px-3 py-2 text-sm font-medium text-white hover:bg-brand-hover sm:py-1.5',
                                'cursor-not-allowed opacity-50' => $lines === [],
                            ])
                        >{{ __('Print') }}</button>
                    </div>
                </div>

                <div class="max-w-full overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="hidden bg-gray-50 text-xs uppercase tracking-wide text-gray-500 sm:table-header-group dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-2 font-medium">{{ __('Product name') }}</th>
                                <th class="px-4 py-2 font-medium">{{ __('Code') }}</th>
                                <th class="px-4 py-2 font-medium">{{ __('Quantity') }}</th>
                                <th class="px-4 py-2 font-medium"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($lines as $index => $line)
                                <tr class="block border-t border-gray-100 px-4 py-3 sm:table-row sm:px-0 sm:py-0 dark:border-white/10" wire:key="barcode-line-{{ $line['id'] }}">
                                    <td class="block pb-1 font-medium sm:table-cell sm:px-4 sm:py-2 sm:font-normal">
                                        <span class="mb-1 block text-xs font-normal uppercase tracking-wide text-gray-500 sm:hidden">{{ __('Product name') }}</span>
                                        <span class="break-words">{{ $line['name'] }}</span>
                                    </td>
                                    <td class="block py-1 font-mono text-xs sm:table-cell sm:px-4 sm:py-2">
                                        <span class="mb-1 block font-sans text-xs uppercase tracking-wide text-gray-500 sm:hidden">{{ __('Code') }}</span>
                                        {{ $line['code'] }}
                                    </td>
                                    <td class="block py-1 sm:table-cell sm:px-4 sm:py-2">
                                        <span class="mb-1 block text-xs uppercase tracking-wide text-gray-500 sm:hidden">{{ __('Quantity') }}</span>
                                        <input
                                            type="number"
                                            min="1"
                                            max="100"
                                            inputmode="numeric"
                                            wire:model.live="lines.{{ $index }}.quantity"
                                            class="w-full rounded-lg border border-gray-300 px-2 py-2 text-base sm:w-20 sm:py-1 sm:text-sm dark:border-white/10 dark:bg-gray-950"
                                        >
                                    </td>
                                    <td class="block pt-2 text-right sm:table-cell sm:px-4 sm:py-2">
                                        <button type="button" wire:click="removeLine({{ $index }})" class="rounded-md px-2 py-1 text-red-600 hover:bg-red-50" aria-label="{{ __('Remove :name', ['name' => $line['name']]) }}">×</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-gray-500">{{ __('Search a product to add labels.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="barcode-sheet" @class([
                'max-w-full overflow-x-auto rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900',
                'barcode-sticker' => $this->isSticker(),
            ])>
                <div class="barcode-no-print mb-3 flex items-center gap-2">
                    <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ __('Barcode preview') }}</h2>
                    @if ($this->pageCount() > 0)
                        <span class="rounded-full bg-brand/10 px-2 py-0.5 text-xs font-medium text-brand">
                            {{ $this->pageCount() }} {{ $this->pageCount() === 1 ? 'page' : 'pages' }}
                        </span>
                    @endif
                </div>

                @if ($lines === [])
                    <div class="flex min-h-40 items-center justify-center rounded-lg border border-dashed border-gray-300 text-sm text-gray-500">
                        {{ __('Labels appear here after you add a product.') }}
                    </div>
                @else
                    <div @class([
                        'barcode-labels justify-center',
                        'flex flex-col items-center gap-3' => $this->isSticker(),
                        'mx-auto grid w-max justify-items-center gap-3' => ! $this->isSticker(),
                        'grid-cols-2' => ! $this->isSticker() && $this->paperChoice()['columns'] === 2,
                        'grid-cols-3' => ! $this->isSticker() && $this->paperChoice()['columns'] === 3,
                        'grid-cols-4' => ! $this->isSticker() && $this->paperChoice()['columns'] === 4,
                    ])>
                        @foreach ($this->sheetLabels() as $label)
                            @include('filament.pages.partials.barcode-label', ['line' => $label])
                        @endforeach
                    </div>
                    @if ($this->labelCount() > count($this->sheetLabels()))
                        <p class="barcode-no-print mt-3 text-center text-xs text-gray-500">
                            {{ __('Showing the first :shown of :total labels.', ['shown' => count($this->sheetLabels()), 'total' => $this->labelCount()]) }}
                        </p>
                    @endif
                @endif
            </section>
        </div>

        <aside class="barcode-no-print min-w-0 rounded-xl border border-gray-200 bg-white xl:sticky xl:top-4 dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-4 py-3 dark:border-white/10">
                <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ __('Live preview') }}</h2>
                <div class="flex gap-1 text-xs">
                    @foreach ([100, 150, 200] as $level)
                        <button
                            type="button"
                            wire:click="setZoom({{ $level }})"
                            @class([
                                'rounded px-1.5 py-0.5',
                                'bg-brand text-white' => $zoom === $level,
                                'text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10' => $zoom !== $level,
                            ])
                        >{{ $level }}%</button>
                    @endforeach
                </div>
            </div>

            <div class="min-h-48 max-w-full overflow-auto bg-[radial-gradient(circle,_rgba(0,0,0,0.08)_1px,_transparent_1px)] bg-[size:10px_10px] px-4 py-8 dark:bg-[radial-gradient(circle,_rgba(255,255,255,0.12)_1px,_transparent_1px)]">
                @if ($lines === [])
                    <div class="mx-auto flex h-28 w-44 items-center justify-center rounded border border-dashed border-gray-300 bg-white text-xs text-gray-400">
                        {{ __('No label yet') }}
                    </div>
                @else
                    @php($preview = $this->previewMetrics())
                    <div class="mx-auto" style="width: {{ $preview['width'] }}px; height: {{ $preview['height'] }}px;">
                        <div class="origin-top-left" style="transform: scale({{ $preview['scale'] }})">
                            @include('filament.pages.partials.barcode-label', ['line' => $lines[array_key_last($lines)]])
                        </div>
                    </div>
                @endif
            </div>

            <div class="px-4 py-3 text-xs text-gray-500">
                <span>{{ $this->labelSize() }}</span>
            </div>
        </aside>
    </div>

    <script type="application/json" id="barcode-print-data">
        {!! json_encode($this->printPayload(), JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}
    </script>

    @vite('resources/js/print-barcode.js')
</x-filament-panels::page>
