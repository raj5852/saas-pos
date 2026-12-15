<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Category;
use App\Models\OrderDetail;
use App\Models\PurchaseDetail;
use App\Models\ReturnListProduct;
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
        $sales = OrderDetail::query()
            ->join('products', 'order_details.product_id', '=', 'products.id')
            ->select('products.category_id')
            ->selectRaw('sum(order_details.main_sub_qty) as qty')
            ->selectRaw('sum(order_details.net_amount) as amount')
            ->groupBy('products.category_id');

        $returns = ReturnListProduct::query()
            ->join('products', 'return_list_products.product_id', '=', 'products.id')
            ->select('products.category_id')
            ->selectRaw('sum(return_list_products.main_sub_unit) as qty')
            ->selectRaw('sum(return_list_products.amount) as amount')
            ->groupBy('products.category_id');

        $purchases = PurchaseDetail::query()
            ->join('products', 'purchase_details.product_id', '=', 'products.id')
            ->select('products.category_id')
            ->selectRaw('sum(purchase_details.quantity_in_sub_units) as qty')
            ->selectRaw('sum(purchase_details.net_purchase_rate) as amount')
            ->groupBy('products.category_id');

        return Category::query()
            ->select('categories.*')
            ->selectRaw('coalesce(sales.qty, 0) - coalesce(returns.qty, 0) as total_sales_quantity')
            ->selectRaw('coalesce(sales.amount, 0) - coalesce(returns.amount, 0) as total_sales_amount')
            ->selectRaw('coalesce(purchases.qty, 0) as total_purchase_quantity')
            ->selectRaw('coalesce(purchases.amount, 0) as total_purchase_amount')
            ->leftJoinSub($sales, 'sales', 'sales.category_id', '=', 'categories.id')
            ->leftJoinSub($returns, 'returns', 'returns.category_id', '=', 'categories.id')
            ->leftJoinSub($purchases, 'purchases', 'purchases.category_id', '=', 'categories.id')
            ->orderBy('categories.name');
    }

    /**
     * @return array<int, float>
     */
    public static function salesPurchaseCostByCategoryId(): array
    {
        $totals = [];

        self::accumulateLineCosts(self::saleCostQuery(), 'main_sub_qty', $totals, 1);
        self::accumulateLineCosts(self::returnCostQuery(), 'main_sub_unit', $totals, -1);

        return $totals;
    }

    /**
     * @return Builder<OrderDetail>
     */
    private static function saleCostQuery(): Builder
    {
        return OrderDetail::query()
            ->join('products', 'order_details.product_id', '=', 'products.id')
            ->select([
                'products.category_id',
                'products.purchase_cost',
                'products.sub_unit_name',
                'products.related_by_value',
                'order_details.main_sub_qty',
                'order_details.purchase_detail_allocations',
            ])
            ->orderBy('order_details.id');
    }

    /**
     * @return Builder<ReturnListProduct>
     */
    private static function returnCostQuery(): Builder
    {
        return ReturnListProduct::query()
            ->join('products', 'return_list_products.product_id', '=', 'products.id')
            ->select([
                'products.category_id',
                'products.purchase_cost',
                'products.sub_unit_name',
                'products.related_by_value',
                'return_list_products.main_sub_unit',
                'return_list_products.purchase_detail_allocations',
            ])
            ->orderBy('return_list_products.id');
    }

    /**
     * @param  Builder<OrderDetail>|Builder<ReturnListProduct>  $query
     * @param  array<int, float>  $totals
     */
    private static function accumulateLineCosts(Builder $query, string $quantityColumn, array &$totals, int $sign): void
    {
        $pending = [];
        $rateIds = [];

        foreach ($query->toBase()->cursor() as $row) {
            $categoryId = (int) $row->category_id;
            $allocations = self::allocationSlices($row->purchase_detail_allocations);

            if ($allocations === []) {
                $cost = self::quantityCost(
                    (int) $row->{$quantityColumn},
                    (float) $row->purchase_cost,
                    $row->sub_unit_name,
                    $row->related_by_value,
                );
                self::addCategoryCost($totals, $categoryId, $cost, $sign);

                continue;
            }

            $resolved = 0.0;
            $unresolved = [];

            foreach ($allocations as $slice) {
                $purchaseDetailId = (int) ($slice['purchase_detail_id'] ?? 0);
                $quantity = (int) ($slice['quantity'] ?? 0);

                if ($purchaseDetailId < 1 || $quantity < 1) {
                    continue;
                }

                $storedRate = $slice['purchase_rate'] ?? null;

                if (is_numeric($storedRate)) {
                    $resolved += self::quantityCost($quantity, (float) $storedRate, $row->sub_unit_name, $row->related_by_value);

                    continue;
                }

                $unresolved[] = ['id' => $purchaseDetailId, 'quantity' => $quantity];
                $rateIds[$purchaseDetailId] = $purchaseDetailId;
            }

            if ($unresolved === []) {
                self::addCategoryCost($totals, $categoryId, round($resolved, 2), $sign);

                continue;
            }

            $pending[] = [
                'category_id' => $categoryId,
                'purchase_cost' => (float) $row->purchase_cost,
                'sub_unit_name' => $row->sub_unit_name,
                'related_by_value' => $row->related_by_value,
                'resolved' => $resolved,
                'slices' => $unresolved,
            ];
        }

        $rates = $rateIds === []
            ? collect()
            : PurchaseDetail::query()->whereIn('id', array_values($rateIds))->pluck('purchase_rate', 'id');

        foreach ($pending as $line) {
            $cost = $line['resolved'];

            foreach ($line['slices'] as $slice) {
                $rate = (float) ($rates[$slice['id']] ?? $line['purchase_cost']);
                $cost += self::quantityCost($slice['quantity'], $rate, $line['sub_unit_name'], $line['related_by_value']);
            }

            self::addCategoryCost($totals, $line['category_id'], round($cost, 2), $sign);
        }
    }

    /**
     * @param  Collection<int, float|string>  $purchaseRates
     */
    public static function orderDetailPurchaseCost(OrderDetail $detail, Collection $purchaseRates): float
    {
        $product = $detail->product;

        return self::allocatedCost(
            $detail->purchase_detail_allocations ?? [],
            (int) $detail->main_sub_qty,
            (float) $product->purchase_cost,
            $product->sub_unit_name,
            $product->related_by_value,
            $purchaseRates,
        );
    }

    /**
     * @param  Collection<int, float|string>  $purchaseRates
     */
    public static function returnLinePurchaseCost(ReturnListProduct $line, Collection $purchaseRates): float
    {
        $product = $line->product;

        return self::allocatedCost(
            $line->purchase_detail_allocations ?? [],
            (int) $line->main_sub_unit,
            (float) $product->purchase_cost,
            $product->sub_unit_name,
            $product->related_by_value,
            $purchaseRates,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>|string|null  $allocations
     * @return list<array<string, mixed>>
     */
    private static function allocationSlices(array|string|null $allocations): array
    {
        if (is_string($allocations)) {
            $decoded = json_decode($allocations, true);
            $allocations = is_array($decoded) ? $decoded : [];
        }

        return array_values($allocations ?? []);
    }

    /**
     * @param  list<array<string, mixed>>  $allocations
     * @param  Collection<int, float|string>  $purchaseRates
     */
    private static function allocatedCost(
        array $allocations,
        int $quantity,
        float $purchaseCost,
        mixed $subUnitName,
        mixed $relatedByValue,
        Collection $purchaseRates,
    ): float {
        if ($allocations === []) {
            return self::quantityCost($quantity, $purchaseCost, $subUnitName, $relatedByValue);
        }

        $cost = 0.0;

        foreach ($allocations as $slice) {
            $purchaseDetailId = (int) ($slice['purchase_detail_id'] ?? 0);
            $sliceQuantity = (int) ($slice['quantity'] ?? 0);

            if ($purchaseDetailId < 1 || $sliceQuantity < 1) {
                continue;
            }

            $storedRate = $slice['purchase_rate'] ?? null;
            $rate = is_numeric($storedRate)
                ? (float) $storedRate
                : (float) ($purchaseRates[$purchaseDetailId] ?? $purchaseCost);
            $cost += self::quantityCost($sliceQuantity, $rate, $subUnitName, $relatedByValue);
        }

        return round($cost, 2);
    }

    private static function quantityCost(int $quantity, float $mainUnitPrice, mixed $subUnitName, mixed $relatedByValue): float
    {
        if (filled($subUnitName) && filled($relatedByValue)) {
            return round(($quantity * $mainUnitPrice) / (int) $relatedByValue, 2);
        }

        return round($quantity * $mainUnitPrice, 2);
    }

    /**
     * @param  array<int, float>  $totals
     */
    private static function addCategoryCost(array &$totals, int $categoryId, float $cost, int $sign): void
    {
        $totals[$categoryId] = round(($totals[$categoryId] ?? 0) + ($sign * $cost), 2);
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
