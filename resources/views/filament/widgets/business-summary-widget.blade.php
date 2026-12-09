@php
    use Filament\Support\Icons\Heroicon;

    $summary = $this->businessSummary();
    $money = fn (float $amount): string => number_format($amount, 2);
    $integer = fn (int|float $amount): string => (string) (int) $amount;

    $cards = [
        [
            'label' => 'Net Sale',
            'amount' => $summary['net_sale'],
            'icon' => Heroicon::OutlinedChartBar,
            'icon_bg' => 'bg-violet-100 dark:bg-violet-500/10',
            'icon_color' => 'text-violet-600 dark:text-violet-400',
        ],
        [
            'label' => 'Sale Due',
            'amount' => $summary['sale_due'],
            'icon' => Heroicon::OutlinedDocumentText,
            'icon_bg' => 'bg-sky-100 dark:bg-sky-500/10',
            'icon_color' => 'text-sky-600 dark:text-sky-400',
        ],
        [
            'label' => 'Sale Return',
            'amount' => $summary['sale_return'],
            'icon' => Heroicon::OutlinedArrowUturnLeft,
            'icon_bg' => 'bg-orange-100 dark:bg-orange-500/10',
            'icon_color' => 'text-orange-600 dark:text-orange-400',
        ],
        [
            'label' => 'Expense',
            'amount' => $summary['expense'],
            'icon' => Heroicon::OutlinedWallet,
            'icon_bg' => 'bg-pink-100 dark:bg-pink-500/10',
            'icon_color' => 'text-pink-600 dark:text-pink-400',
        ],
        [
            'label' => 'Net Purchase',
            'amount' => $summary['net_purchase'],
            'icon' => Heroicon::OutlinedArrowDownTray,
            'icon_bg' => 'bg-amber-100 dark:bg-amber-500/10',
            'icon_color' => 'text-amber-600 dark:text-amber-400',
        ],
        [
            'label' => 'Purchase Due',
            'amount' => $summary['purchase_due'],
            'icon' => Heroicon::OutlinedCreditCard,
            'icon_bg' => 'bg-stone-100 dark:bg-stone-500/10',
            'icon_color' => 'text-stone-600 dark:text-stone-400',
        ],
        [
            'label' => 'Profit',
            'amount' => $summary['profit'],
            'format' => 'money',
            'icon' => Heroicon::OutlinedTrophy,
            'icon_bg' => 'bg-blue-100 dark:bg-blue-500/10',
            'icon_color' => 'text-blue-600 dark:text-blue-400',
        ],
        [
            'label' => 'Total SMS Available',
            'amount' => $summary['sms_available'],
            'format' => 'integer',
            'icon' => Heroicon::OutlinedChatBubbleLeftRight,
            'icon_bg' => 'bg-indigo-100 dark:bg-indigo-500/10',
            'icon_color' => 'text-indigo-600 dark:text-indigo-400',
        ],
    ];
@endphp

<x-filament-widgets::widget>
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach ($cards as $card)
            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <div @class([
                    'flex size-10 shrink-0 items-center justify-center rounded-lg',
                    $card['icon_bg'],
                ])>
                    <x-filament::icon
                        :icon="$card['icon']"
                        @class(['size-5', $card['icon_color']])
                    />
                </div>
                <div class="min-w-0">
                    <p class="truncate text-xs font-medium text-gray-500 dark:text-gray-400">
                        {{ __($card['label']) }}
                    </p>
                    <p class="text-lg font-semibold tabular-nums text-gray-950 dark:text-white">
                        {{ ($card['format'] ?? 'money') === 'integer' ? $integer($card['amount']) : $money((float) $card['amount']) }}
                    </p>
                </div>
            </div>
        @endforeach
    </div>
</x-filament-widgets::widget>