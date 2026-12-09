<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TopSellingProductsTable extends TableWidget
{
    use HasWidgetShield;

    protected static ?int $sort = -7;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 1,
    ];

    public static function topSellingProductsQuery(): Builder
    {
        return Product::query()
            ->select('products.*')
            ->selectRaw('COALESCE(SUM(order_details.main_sub_qty), 0) as total_qty_sold')
            ->selectRaw('COALESCE(SUM(order_details.net_amount), 0) as total_sales')
            ->join('order_details', 'order_details.product_id', '=', 'products.id')
            ->groupBy('products.id')
            ->orderByDesc('total_qty_sold')
            ->limit(5);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Top selling products'))
            ->description(__('Highest quantity sold (all time)'))
            ->query(fn (): Builder => self::topSellingProductsQuery())
            ->columns([
                TextColumn::make('product_name')
                    ->label(__('Product'))
                    ->searchable(false),
                TextColumn::make('total_qty_sold')
                    ->label(__('Qty sold'))
                    ->numeric()
                    ->alignEnd(),
                TextColumn::make('total_sales')
                    ->label(__('Sales'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd(),
            ])
            ->paginated(false)
            ->searchable(false)
            ->headerActions([
                Action::make('viewProducts')
                    ->label(__('All products'))
                    ->icon(Heroicon::OutlinedCube)
                    ->url(ProductResource::getUrl('index')),
            ]);
    }
}
