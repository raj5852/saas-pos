<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Product;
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
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use UnitEnum;

class TopProductsReport extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable {
        makeTable as makeBaseTable;
    }
    use TranslatesNavigation;

    protected static ?string $slug = 'top-products-report';

    protected static ?string $navigationLabel = 'Top Products';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 10;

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
        return __('Top Products');
    }

    /**
     * @return Builder<Product>
     */
    public static function topProductsQuery(CarbonInterface $start, CarbonInterface $end): Builder
    {
        $rangeStart = $start->copy()->startOfDay()->toDateString();
        $rangeEnd = $end->copy()->startOfDay()->toDateString().' 23:59:59';

        $ordersInRange = function (Builder $orderQuery) use ($rangeStart, $rangeEnd): void {
            $orderQuery->whereBetween('date', [$rangeStart, $rangeEnd]);
        };

        $orderDetailsInRange = function (Builder $query) use ($ordersInRange): void {
            $query->whereHas('order', $ordersInRange);
        };

        $query = Product::query()
            ->whereHas('orderDetails', $orderDetailsInRange);

        Product::withSoldAndReturnSums($query, $ordersInRange);

        return Product::orderByNetSoldQuantity($query)
            ->orderBy('product_name');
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

        if ($end->lt($start)) {
            Notification::make()
                ->title(__('End date must be on or after start date.'))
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
            ->query(function (): Builder {
                $period = $this->resolvedPeriod();

                if ($period === null) {
                    return Product::query()->whereRaw('0 = 1');
                }

                [$start, $end] = $period;

                return self::topProductsQuery($start, $end);
            })
            ->columns([
                TextColumn::make('product_name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('product_code')
                    ->label(__('Code'))
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('sold_quantity')
                    ->label(__('Sold quantity'))
                    ->state(fn (Product $record): float => $record->netSoldQuantity())
                    ->numeric(decimalPlaces: 0)
                    ->alignEnd()
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return Product::orderByNetSoldQuantity($query, $direction);
                    }),
            ])
            ->defaultSort('sold_quantity', 'desc')
            ->filters([
                Filter::make('period')
                    ->label(__('Date range'))
                    ->schema([
                        DatePicker::make('start_date')
                            ->label(__('Start date'))
                            ->native(false)
                            ->closeOnDateSelection()
                            ->default(now()->startOfMonth()),
                        DatePicker::make('end_date')
                            ->label(__('End date'))
                            ->native(false)
                            ->closeOnDateSelection()
                            ->default(now()->endOfMonth()),
                    ])
                    ->columns(2)
                    ->query(fn (): bool => true),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->deferFilters(false)
            ->defaultPaginationPageOption(25)
            ->paginated([10, 25, 50])
            ->paginationMode(PaginationMode::Default)
            ->searchable()
            ->toolbarActions([]);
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
