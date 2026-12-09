<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\ReturnList;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use UnitEnum;

class DailyReport extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable {
        makeTable as makeBaseTable;
    }
    use TranslatesNavigation;

    protected static ?string $slug = 'daily-report';

    protected static ?string $navigationLabel = 'Daily Report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 5;

    #[Url(as: 'reordering')]
    #[Locked]
    public bool $isTableReordering = false;

    /**
     * @var array<string, mixed>|null
     */
    #[Url(as: 'filters')]
    public ?array $tableFilters = null;

    #[Url(as: 'grouping')]
    public ?string $tableGrouping = null;

    /**
     * @var ?string
     */
    #[Url(as: 'search')]
    public $tableSearch = '';

    #[Url(as: 'sort')]
    public ?string $tableSort = null;

    public function getTitle(): string|Htmlable
    {
        return __('Daily Report');
    }

    /**
     * @return list<array{
     *     date: string,
     *     sell_amount: float,
     *     purchase_amount: float,
     *     expenses: float,
     *     returned: float,
     *     gross_profit: float,
     *     net_profit: float,
     * }>
     */
    public static function dailyRows(CarbonInterface $start, CarbonInterface $end): array
    {
        $rangeStart = $start->copy()->startOfDay();
        $rangeEnd = $end->copy()->startOfDay();
        $rangeStartDate = $rangeStart->toDateString();
        $rangeEndDate = $rangeEnd->toDateString();

        $salesByDay = Order::query()
            ->whereDate('date', '>=', $rangeStartDate)
            ->whereDate('date', '<=', $rangeEndDate)
            ->get(['date', 'receivable', 'profit'])
            ->groupBy(fn (Order $order): string => $order->date->format('Y-m-d'))
            ->map(fn (Collection $orders): array => [
                'sell_amount' => round((float) $orders->sum('receivable'), 2),
                'gross_profit' => round((float) $orders->sum('profit'), 2),
            ]);

        $purchasesByDay = Purchase::query()
            ->whereDate('date', '>=', $rangeStartDate)
            ->whereDate('date', '<=', $rangeEndDate)
            ->get(['date', 'payable'])
            ->groupBy(fn (Purchase $purchase): string => $purchase->date->format('Y-m-d'))
            ->map(fn (Collection $purchases): float => round((float) $purchases->sum('payable'), 2));

        $expensesByDay = Expense::query()
            ->whereDate('expense_date', '>=', $rangeStartDate)
            ->whereDate('expense_date', '<=', $rangeEndDate)
            ->get(['expense_date', 'expense_amount'])
            ->groupBy(fn (Expense $expense): string => $expense->expense_date->format('Y-m-d'))
            ->map(fn (Collection $expenses): float => round((float) $expenses->sum('expense_amount'), 2));

        $returnsByDay = ReturnList::query()
            ->whereBetween('created_at', [
                $rangeStart,
                $rangeEnd->copy()->endOfDay(),
            ])
            ->get(['created_at', 'total'])
            ->groupBy(fn (ReturnList $return): string => $return->created_at->format('Y-m-d'))
            ->map(fn (Collection $returns): float => round((float) $returns->sum('total'), 2));

        $rows = [];
        $cursor = $rangeStart->copy();

        while ($cursor->lte($rangeEnd)) {
            $key = $cursor->toDateString();
            $sales = $salesByDay[$key] ?? ['sell_amount' => 0.0, 'gross_profit' => 0.0];
            $sellAmount = (float) $sales['sell_amount'];
            $grossProfit = (float) $sales['gross_profit'];
            $purchaseAmount = (float) ($purchasesByDay[$key] ?? 0);
            $expenseTotal = (float) ($expensesByDay[$key] ?? 0);
            $returned = (float) ($returnsByDay[$key] ?? 0);
            $netProfit = round($grossProfit - $expenseTotal - $returned, 2);

            $rows[] = [
                'date' => $cursor->format('d M Y'),
                'date_sort' => $key,
                'sell_amount' => $sellAmount,
                'purchase_amount' => $purchaseAmount,
                'expenses' => $expenseTotal,
                'returned' => $returned,
                'gross_profit' => $grossProfit,
                'net_profit' => $netProfit,
            ];

            $cursor->addDay();
        }

        usort($rows, fn (array $a, array $b): int => strcmp($a['date_sort'], $b['date_sort']));

        return array_map(function (array $row): array {
            unset($row['date_sort']);

            return $row;
        }, $rows);
    }

    /**
     * @return array{0: CarbonInterface, 1: CarbonInterface}|null
     */
    public function resolvedPeriod(): ?array
    {
        $period = $this->tableFilters['period'] ?? [];
        $startInput = $period['start_date'] ?? null;
        $endInput = $period['end_date'] ?? null;

        $start = filled($startInput)
            ? Carbon::parse($startInput)->startOfDay()
            : now()->copy()->startOfMonth();

        $end = filled($endInput)
            ? Carbon::parse($endInput)->startOfDay()
            : now()->copy()->endOfMonth()->startOfDay();

        if ($end->gt(now()->copy()->startOfDay())) {
            $end = now()->copy()->startOfDay();
        }

        if ($end->lt($start)) {
            Notification::make()
                ->title(__('End date must be on or after start date.'))
                ->danger()
                ->send();

            return null;
        }

        $monthCount = $start->copy()->startOfMonth()->diffInMonths($end->copy()->startOfMonth()) + 1;

        if ($monthCount > 60) {
            Notification::make()
                ->title(__('You can select at most 5 years (60 months).'))
                ->danger()
                ->send();

            return null;
        }

        return [$start, $end];
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->records(function (): array {
                $period = $this->resolvedPeriod();

                if ($period === null) {
                    return [];
                }

                [$start, $end] = $period;
                $records = [];

                foreach (self::dailyRows($start, $end) as $index => $row) {
                    $records[$index + 1] = $row;
                }

                return $records;
            })
            ->columns([
                TextColumn::make('date')
                    ->label(__('Date')),
                TextColumn::make('sell_amount')
                    ->label(__('Sell amount'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd(),
                TextColumn::make('purchase_amount')
                    ->label(__('Purchase amount'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd(),
                TextColumn::make('expenses')
                    ->label(__('Expenses'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd(),
                TextColumn::make('returned')
                    ->label(__('Returned'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd(),
                TextColumn::make('gross_profit')
                    ->label(__('Sell/Gross profit'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd(),
                TextColumn::make('net_profit')
                    ->label(__('Net profit'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd()
                    ->color(fn (array $record): string => (float) $record['net_profit'] >= 0 ? 'success' : 'danger'),
            ])
            ->filters([
                Filter::make('period')
                    ->label(__('Date range'))
                    ->schema([
                        DatePicker::make('start_date')
                            ->label(__('Start date'))
                            ->native(false)
                            ->closeOnDateSelection()
                            ->default(now()->startOfMonth())
                            ->maxDate(now()),
                        DatePicker::make('end_date')
                            ->label(__('End date'))
                            ->native(false)
                            ->closeOnDateSelection()
                            ->default(now())
                            ->maxDate(now()),
                    ])
                    ->columns(2)
                    ->query(fn (): bool => true),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->deferFilters(false)
            ->defaultPaginationPageOption(31)
            ->paginated([10, 25, 31, 50])
            ->paginationMode(PaginationMode::Default)
            ->searchable(false);
    }

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                EmbeddedTable::make(),
            ]);
    }
}
