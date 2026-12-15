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
        $rangeEndBound = $rangeEndDate.' 23:59:59';
        $driver = Order::query()->getConnection()->getDriverName();
        $orderDay = self::daySql($driver, 'date');
        $expenseDay = self::daySql($driver, 'expense_date');
        $returnDay = self::daySql($driver, 'sale_date');

        $salesByDay = Order::query()
            ->whereBetween('date', [$rangeStartDate, $rangeEndBound])
            ->selectRaw("{$orderDay} as day_key")
            ->selectRaw('SUM(receivable - product_returned) as sell_amount')
            ->selectRaw('SUM(profit) as gross_profit')
            ->groupByRaw($orderDay)
            ->get()
            ->keyBy('day_key');

        $purchasesByDay = Purchase::query()
            ->whereBetween('date', [$rangeStartDate, $rangeEndBound])
            ->selectRaw("{$orderDay} as day_key")
            ->selectRaw('SUM(payable) as total')
            ->groupByRaw($orderDay)
            ->pluck('total', 'day_key');

        $expensesByDay = Expense::query()
            ->whereBetween('expense_date', [$rangeStartDate, $rangeEndBound])
            ->selectRaw("{$expenseDay} as day_key")
            ->selectRaw('SUM(expense_amount) as total')
            ->groupByRaw($expenseDay)
            ->pluck('total', 'day_key');

        $returnsByDay = ReturnList::query()
            ->whereBetween('sale_date', [$rangeStartDate, $rangeEndBound])
            ->selectRaw("{$returnDay} as day_key")
            ->selectRaw('SUM(total) as total')
            ->groupByRaw($returnDay)
            ->pluck('total', 'day_key');

        $rows = [];
        $cursor = $rangeStart->copy();

        while ($cursor->lte($rangeEnd)) {
            $key = $cursor->toDateString();
            $sale = $salesByDay->get($key);
            $sellAmount = round((float) ($sale->sell_amount ?? 0), 2);
            $grossProfit = round((float) ($sale->gross_profit ?? 0), 2);
            $purchaseAmount = round((float) ($purchasesByDay[$key] ?? 0), 2);
            $expenseTotal = round((float) ($expensesByDay[$key] ?? 0), 2);
            $returned = round((float) ($returnsByDay[$key] ?? 0), 2);
            $netProfit = round($grossProfit - $expenseTotal, 2);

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

    private static function daySql(string $driver, string $column): string
    {
        return match ($driver) {
            'sqlite' => "strftime('%Y-%m-%d', {$column})",
            'pgsql' => "to_char({$column}, 'YYYY-MM-DD')",
            default => "DATE_FORMAT({$column}, '%Y-%m-%d')",
        };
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
