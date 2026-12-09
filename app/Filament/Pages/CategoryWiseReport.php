<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Category;
use App\Models\OrderDetail;
use App\Models\PurchaseDetail;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use UnitEnum;

class CategoryWiseReport extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable {
        makeTable as makeBaseTable;
    }
    use TranslatesNavigation;

    protected static ?string $slug = 'category-wise-report';

    protected static ?string $navigationLabel = 'Category-wise Report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 12;

    /**
     * @var array<int, float>|null
     */
    protected ?array $salesPurchaseCostByCategory = null;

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
        return __('Category-wise Report');
    }

    /**
     * @return Builder<Category>
     */
    public static function categoryWiseQuery(): Builder
    {
        return Category::query()
            ->select('categories.*')
            ->selectSub(
                OrderDetail::query()
                    ->join('products', 'order_details.product_id', '=', 'products.id')
                    ->whereColumn('products.category_id', 'categories.id')
                    ->selectRaw('coalesce(sum(order_details.main_sub_qty), 0)'),
                'total_sales_quantity',
            )
            ->selectSub(
                OrderDetail::query()
                    ->join('products', 'order_details.product_id', '=', 'products.id')
                    ->whereColumn('products.category_id', 'categories.id')
                    ->selectRaw('coalesce(sum(order_details.net_amount), 0)'),
                'total_sales_amount',
            )
            ->selectSub(
                PurchaseDetail::query()
                    ->join('products', 'purchase_details.product_id', '=', 'products.id')
                    ->whereColumn('products.category_id', 'categories.id')
                    ->selectRaw('coalesce(sum(purchase_details.quantity_in_sub_units), 0)'),
                'total_purchase_quantity',
            )
            ->selectSub(
                PurchaseDetail::query()
                    ->join('products', 'purchase_details.product_id', '=', 'products.id')
                    ->whereColumn('products.category_id', 'categories.id')
                    ->selectRaw('coalesce(sum(purchase_details.net_purchase_rate), 0)'),
                'total_purchase_amount',
            )
            ->orderBy('name');
    }

    /**
     * @return array<int, float>
     */
    public static function salesPurchaseCostByCategoryId(): array
    {
        $details = OrderDetail::query()
            ->with('product')
            ->get();

        if ($details->isEmpty()) {
            return [];
        }

        $purchaseDetailIds = $details
            ->flatMap(function (OrderDetail $detail): array {
                return collect($detail->purchase_detail_allocations ?? [])
                    ->pluck('purchase_detail_id')
                    ->all();
            })
            ->map(fn (mixed $id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        /** @var Collection<int, float|string> $purchaseRates */
        $purchaseRates = $purchaseDetailIds === []
            ? collect()
            : PurchaseDetail::query()->whereIn('id', $purchaseDetailIds)->pluck('purchase_rate', 'id');

        $totals = [];

        foreach ($details as $detail) {
            $categoryId = $detail->product->category_id;
            $cost = self::orderDetailPurchaseCost($detail, $purchaseRates);
            $totals[$categoryId] = round(($totals[$categoryId] ?? 0) + $cost, 2);
        }

        return $totals;
    }

    /**
     * @param  Collection<int, float|string>  $purchaseRates
     */
    public static function orderDetailPurchaseCost(OrderDetail $detail, Collection $purchaseRates): float
    {
        $product = $detail->product;
        $allocations = $detail->purchase_detail_allocations ?? [];

        if ($allocations === []) {
            return $product->inventoryValueFromMainUnitPrice((float) $product->purchase_cost, (int) $detail->main_sub_qty);
        }

        $cost = 0.0;

        foreach ($allocations as $slice) {
            $purchaseDetailId = (int) ($slice['purchase_detail_id'] ?? 0);
            $quantity = (int) ($slice['quantity'] ?? 0);

            if ($purchaseDetailId < 1 || $quantity < 1) {
                continue;
            }

            $rate = (float) ($purchaseRates[$purchaseDetailId] ?? $product->purchase_cost);
            $cost += $product->inventoryValueFromMainUnitPrice($rate, $quantity);
        }

        return round($cost, 2);
    }

    /**
     * @return array<int, float>
     */
    protected function salesPurchaseCosts(): array
    {
        return $this->salesPurchaseCostByCategory ??= self::salesPurchaseCostByCategoryId();
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => self::categoryWiseQuery())
            ->columns([
                TextColumn::make('name')
                    ->label(__('Category name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('total_sales_quantity')
                    ->label(__('Total sales quantity'))
                    ->numeric(decimalPlaces: 0)
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('total_purchase_quantity')
                    ->label(__('Total purchase quantity'))
                    ->numeric(decimalPlaces: 0)
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('total_sales_amount')
                    ->label(__('Total sales amount'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('total_purchase_amount')
                    ->label(__('Total purchase amount'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('profit')
                    ->label(__('Profit'))
                    ->state(function (Category $record): float {
                        $salesAmount = round((float) $record->total_sales_amount, 2);
                        $salesCost = $this->salesPurchaseCosts()[$record->id] ?? 0.0;

                        return round($salesAmount - $salesCost, 2);
                    })
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd()
                    ->color(fn (Category $record): string => $this->categoryProfit($record) >= 0 ? 'success' : 'danger'),
            ])
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginated([10, 25, 50])
            ->paginationMode(PaginationMode::Default)
            ->searchable()
            ->toolbarActions([]);
    }

    protected function categoryProfit(Category $record): float
    {
        $salesAmount = round((float) $record->total_sales_amount, 2);
        $salesCost = $this->salesPurchaseCosts()[$record->id] ?? 0.0;

        return round($salesAmount - $salesCost, 2);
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
