<div class="barcode-label border border-gray-300 bg-white px-1 py-1 text-center text-gray-900">
    @if ($showName)
        <p class="barcode-label-name truncate font-semibold uppercase leading-tight">
            {{ $line['name'] }}
        </p>
    @endif

    @if ($showBarcode)
        <svg
            data-barcode="{{ $line['code'] }}"
            class="mx-auto mt-1 w-full"
            role="img"
            aria-label="{{ __('Barcode :code', ['code' => $line['code']]) }}"
        ></svg>
    @endif

    @if ($showCode)
        <p class="barcode-label-code mt-0.5 font-mono tracking-[0.14em] text-gray-700">
            {{ $line['code'] !== '' ? $line['code'] : '—' }}
        </p>
    @endif

    @if ($showPrice)
        <p class="barcode-label-price font-semibold leading-tight">
            {{ $this->priceText($line['price']) }}
        </p>
    @endif
</div>
