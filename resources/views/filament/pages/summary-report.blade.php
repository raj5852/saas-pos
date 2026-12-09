@php
    $summary = $this->summary();
    $money = fn (float $amount): string => number_format($amount, 2);
    $boxes = [
        'Sale Amount' => $summary['sale_amount'],
        'Purchase Cost' => $summary['purchase_cost'],
        'Expense' => $summary['expense'],
        'Sell Profit' => $summary['sell_profit'],
    ];
    $range = $this->resolvedRange();
    $maxMonth = now()->format('Y-m');
@endphp

<x-filament-panels::page>
    <div class="mb-6 grid gap-4 rounded-xl border border-gray-300 bg-white p-4 shadow-sm sm:grid-cols-2 lg:max-w-xl dark:border-gray-600 dark:bg-gray-900">
        <div>
            <label for="summary-start-month" class="text-sm font-medium text-gray-950 dark:text-white">
                {{ __('Start month') }}
            </label>
            <input
                id="summary-start-month"
                type="month"
                wire:model.live="startMonth"
                max="{{ $maxMonth }}"
                class="mt-1 block w-full rounded-lg border-gray-300 bg-white text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-900 dark:text-white"
            />
        </div>
        <div>
            <label for="summary-end-month" class="text-sm font-medium text-gray-950 dark:text-white">
                {{ __('End month') }}
            </label>
            <input
                id="summary-end-month"
                type="month"
                wire:model.live="endMonth"
                max="{{ $maxMonth }}"
                class="mt-1 block w-full rounded-lg border-gray-300 bg-white text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-900 dark:text-white"
            />
        </div>
    </div>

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

    @if ($range)
        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="min-w-0" wire:key="summary-top-products-{{ $range[0] }}-{{ $range[1] }}">
                @livewire(\App\Filament\Widgets\SummaryTopSaleProductsTable::class, ['rangeStart' => $range[0], 'rangeEnd' => $range[1]])
            </div>
            <div class="min-w-0" wire:key="summary-expenses-{{ $range[0] }}-{{ $range[1] }}">
                @livewire(\App\Filament\Widgets\SummaryExpensesTable::class, ['rangeStart' => $range[0], 'rangeEnd' => $range[1]])
            </div>
            <div class="min-w-0" wire:key="summary-supplier-{{ $range[0] }}-{{ $range[1] }}">
                @livewire(\App\Filament\Widgets\SummarySupplierPaymentsTable::class, ['rangeStart' => $range[0], 'rangeEnd' => $range[1]])
            </div>
            <div class="min-w-0" wire:key="summary-customer-{{ $range[0] }}-{{ $range[1] }}">
                @livewire(\App\Filament\Widgets\SummaryCustomerReceiptsTable::class, ['rangeStart' => $range[0], 'rangeEnd' => $range[1]])
            </div>
        </div>
    @else
        <p class="mt-6 text-sm text-gray-600 dark:text-gray-400">
            {{ __('Choose a valid month range (end month on or after start month, at most 60 months) to load the tables.') }}
        </p>
    @endif
</x-filament-panels::page>