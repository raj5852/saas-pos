<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Expense;
use App\Models\Order;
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
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use UnitEnum;

class ProfitLossReport extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable {
        makeTable as makeBaseTable;
    }
    use TranslatesNavigation;

    protected static ?string $slug = 'profit-loss-report';

    protected static ?string $navigationLabel = 'Profit & Loss Report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 1;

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
        return __('Profit & Loss Report');
    }

    /**
     * @return list<array{
     *     month: string,
     *     sales: float,
     *     cost_of_goods_sold: float,
     *     gross_profit: float,
     *     expenses: float,
     *     net_profit: float,
     * }>
     */
    public static function monthlyRows(CarbonInterface $start, CarbonInterface $end): array
    {
        $rangeStart = $start->copy()->startOfMonth();
        $rangeEnd = $end->copy()->endOfMonth();

        $salesByMonth = Order::query()
            ->whereBetween('date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
            ->get(['date', 'receivable', 'purchase_cost'])
            ->groupBy(fn (Order $order): string => $order->date->format('Y-m'))
            ->map(fn (Collection $orders): array => [
                'sales' => round((float) $orders->sum('receivable'), 2),
                'cost_of_goods_sold' => round((float) $orders->sum('purchase_cost'), 2),
            ]);

        $expensesByMonth = Expense::query()
            ->whereBetween('expense_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
            ->get(['expense_date', 'expense_amount'])
            ->groupBy(fn (Expense $expense): string => $expense->expense_date->format('Y-m'))
            ->map(fn (Collection $expenses): float => round((float) $expenses->sum('expense_amount'), 2));

        $rows = [];
        $cursor = $rangeStart->copy();

        while ($cursor->lte($rangeEnd->copy()->startOfMonth())) {
            $key = $cursor->format('Y-m');
            $sales = (float) ($salesByMonth[$key]['sales'] ?? 0);
            $costOfGoodsSold = (float) ($salesByMonth[$key]['cost_of_goods_sold'] ?? 0);
            $grossProfit = round($sales - $costOfGoodsSold, 2);
            $expenseTotal = (float) ($expensesByMonth[$key] ?? 0);
            $netProfit = round($grossProfit - $expenseTotal, 2);

            $rows[] = [
                'month' => $cursor->format('F Y'),
                'sales' => $sales,
                'cost_of_goods_sold' => $costOfGoodsSold,
                'gross_profit' => $grossProfit,
                'expenses' => $expenseTotal,
                'net_profit' => $netProfit,
            ];

            $cursor->addMonth();
        }

        return $rows;
    }

    /**
     * @return array{0: CarbonInterface, 1: CarbonInterface}|null
     */
    public function resolvedPeriod(): ?array
    {
        $period = $this->tableFilters['period'] ?? [];
        $startInput = $period['start_month'] ?? null;
        $endInput = $period['end_month'] ?? null;

        $start = filled($startInput)
            ? Carbon::parse($startInput)->startOfMonth()
            : now()->copy()->startOfYear();

        $end = filled($endInput)
            ? Carbon::parse($endInput)->startOfMonth()
            : now()->copy()->startOfMonth();

        if ($end->lt($start)) {
            Notification::make()
                ->title(__('End month must be on or after start month.'))
                ->danger()
                ->send();

            return null;
        }

        $monthCount = $start->diffInMonths($end) + 1;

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

                foreach (self::monthlyRows($start, $end) as $index => $row) {
                    $records[$index + 1] = $row;
                }

                return $records;
            })
            ->columns([
                TextColumn::make('month')
                    ->label(__('Month')),
                TextColumn::make('sales')
                    ->label(__('Sales'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd(),
                TextColumn::make('cost_of_goods_sold')
                    ->label(__('Cost of Goods Sold'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd(),
                TextColumn::make('gross_profit')
                    ->label(__('Gross Profit'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd(),
                TextColumn::make('expenses')
                    ->label(__('Expenses'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd(),
                TextColumn::make('net_profit')
                    ->label(__('Net Profit'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd()
                    ->color(fn (array $record): string => (float) $record['net_profit'] >= 0 ? 'success' : 'danger'),
            ])
            ->filters([
                Filter::make('period')
                    ->label(__('Month range'))
                    ->schema([
                        DatePicker::make('start_month')
                            ->label(__('Start month'))
                            ->native(false)
                            ->displayFormat('F Y')
                            ->closeOnDateSelection()
                            ->default(now()->startOfYear())
                            ->maxDate(now()),
                        DatePicker::make('end_month')
                            ->label(__('End month'))
                            ->native(false)
                            ->displayFormat('F Y')
                            ->closeOnDateSelection()
                            ->default(now())
                            ->maxDate(now()),
                    ])
                    ->columns(2)
                    ->query(fn (): bool => true),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->deferFilters(false)
            ->paginated(false)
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
