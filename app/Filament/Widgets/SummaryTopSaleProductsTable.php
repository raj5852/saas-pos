<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\SummaryReport;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class SummaryTopSaleProductsTable extends TableWidget
{
    use HasWidgetShield;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    public string $rangeStart;

    public string $rangeEnd;

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Top sale product'))
            ->query(fn (): Builder => SummaryReport::topSaleProductsQuery($this->rangeStart, $this->rangeEnd))
            ->columns([
                TextColumn::make('product_name')
                    ->label(__('Product name'))
                    ->wrap(),
                TextColumn::make('quantity')
                    ->label(__('Quantity'))
                    ->state(fn ($record): float => $record->netSoldQuantity())
                    ->numeric(decimalPlaces: 0)
                    ->alignEnd(),
                TextColumn::make('sale_amount')
                    ->label(__('Sale amount'))
                    ->state(fn ($record): float => $record->netSaleAmount())
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd(),
            ])
            ->defaultPaginationPageOption(10)
            ->paginated([10, 25, 50])
            ->paginationMode(PaginationMode::Default)
            ->searchable(false)
            ->toolbarActions([]);
    }
}
