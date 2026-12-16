<?php

namespace App\Filament\Superadmin\Widgets;

use App\Models\SubscriptionHistory;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SubscriptionRevenueOverview extends StatsOverviewWidget
{
    protected static ?int $sort = -2;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Subscription revenue';

    protected int|array|null $columns = 3;

    protected function getStats(): array
    {
        $now = now();

        return [
            Stat::make('This month', money(SubscriptionHistory::revenue($now->copy()->startOfMonth(), $now->copy()->endOfMonth())))
                ->description($now->format('F Y'))
                ->icon(Heroicon::OutlinedCalendarDays),
            Stat::make('This year', money(SubscriptionHistory::revenue($now->copy()->startOfYear(), $now->copy()->endOfYear())))
                ->description((string) $now->year)
                ->icon(Heroicon::OutlinedCalendar),
            Stat::make('Total revenue', money(SubscriptionHistory::revenue()))
                ->description('Every added subscription')
                ->icon(Heroicon::OutlinedBanknotes),
        ];
    }
}
