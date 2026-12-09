@php
    $imageUrl = filled($product->product_image)
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($product->product_image)
        : asset('images/404-product.jpg');

    $rows = [
        __('Code') => $product->product_code,
        __('Category') => $product->category?->name,
        __('Brand') => $product->brand?->name ?: __('No Brand'),
        __('Price') => number_format((float) $product->sale_price, 2, '.', ''),
        __('Cost') => number_format((float) $product->purchase_cost, 2, '.', ''),
        __('Stock') => (string) ($product->inventory?->available_stock_in_text ?? 0),
        __('Details') => $product->product_details,
    ];
@endphp

<div class="flex flex-col gap-6 sm:flex-row sm:items-start">
    <img
        src="{{ $imageUrl }}"
        alt=""
        class="size-36 shrink-0 rounded border border-gray-300 object-contain p-2 dark:border-white/15"
    />

    <div class="min-w-0 flex-1 overflow-hidden rounded border border-gray-200 dark:border-white/10">
        @foreach ($rows as $label => $value)
            <div @class([
                'grid grid-cols-[7.5rem_minmax(0,1fr)] text-sm sm:grid-cols-[9rem_minmax(0,1fr)]',
                'border-b border-gray-200 dark:border-white/10' => ! $loop->last,
            ])>
                <div class="border-r border-gray-200 px-3 py-2.5 text-gray-600 dark:border-white/10 dark:text-gray-300">
                    {{ __($label) }}
                </div>
                <div class="whitespace-pre-wrap px-3 py-2.5 text-gray-800 dark:text-gray-100">
                    {{ filled($value) ? $value : '' }}
                </div>
            </div>
        @endforeach
    </div>
</div>
