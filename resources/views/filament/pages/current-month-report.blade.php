@php
    $summary = $this->summary();
    $money = fn (float $amount): string => number_format($amount, 2);
    $boxes = [
        'Sale Amount' => $summary['sale_amount'],
        'Purchase Cost' => $summary['purchase_cost'],
        'Expense' => $summary['expense'],
        'Sell Profit' => $summary['sell_profit'],
    ];
@endphp

<x-filament-panels::page>
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($boxes as $label => $amount)
            <div class="rounded-xl border border-gray-300 bg-white px-4 py-4 shadow-sm dark:border-gray-600 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-400">
                    {{ __($label) }}
                </p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-gray-950 dark:text-white">
                    {{ $money($amount) }}
                </p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="min-w-0">
            @livewire(\App\Filament\Widgets\CurrentMonthTopSaleProductsTable::class)
        </div>
        <div class="min-w-0">
            @livewire(\App\Filament\Widgets\CurrentMonthExpensesTable::class)
        </div>
        <div class="min-w-0">
            @livewire(\App\Filament\Widgets\CurrentMonthSupplierPaymentsTable::class)
        </div>
        <div class="min-w-0">
            @livewire(\App\Filament\Widgets\CurrentMonthCustomerReceiptsTable::class)
        </div>
    </div>
</x-filament-panels::page>