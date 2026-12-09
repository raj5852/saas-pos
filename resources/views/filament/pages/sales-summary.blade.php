@php
    $summary = $this->salesSummary();
    $money = fn (float $amount): string => number_format($amount, 2);
    $boxes = [
        'Sold Today' => $summary['sold_today'],
        'Today Received' => $summary['received_today'],
        'Today Profit' => $summary['profit_today'],
        'Total Sold' => $summary['total_sold'],
    ];
@endphp

<div class="grid grid-cols-2 gap-3 md:grid-cols-4">
    @foreach ($boxes as $label => $amount)
        <div class="flex flex-col gap-1 rounded-xl border border-gray-200 bg-white px-4 py-3 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __($label) }}</p>
            <p class="text-xl font-semibold tabular-nums text-gray-950 dark:text-white">{{ $money($amount) }}</p>
        </div>
    @endforeach
</div>
