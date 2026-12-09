<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;

class LowStockReportTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('product_image')
                    ->label(__('Image'))
                    ->disk('public')
                    ->defaultImageUrl('/images/404-product.jpg'),
                TextColumn::make('product_name')
                    ->label(__('Product name'))
                    ->description(fn ($record): ?string => filled($record->product_code) ? $record->product_code : null)
                    ->searchable(['product_name', 'product_code'])
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label(__('Category'))
                    ->sortable()
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('sale_price')
                    ->label(__('Price'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable()
                    ->alignEnd(),
                TextColumn::make('inventory.sold_in_text')
                    ->label(__('Sale'))
                    ->placeholder('—'),
                TextColumn::make('inventory.purchased_in_text')
                    ->label(__('Purchases'))
                    ->placeholder('—'),
                TextColumn::make('inventory.available_stock_in_text')
                    ->label(__('Available stock'))
                    ->placeholder('—'),
                TextColumn::make('inventory.sale_value')
                    ->label(__('Sell value'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd()
                    ->placeholder('—'),
            ])
            ->defaultSort('product_name')
            ->defaultPaginationPageOption(25)
            ->paginated([10, 25, 50])
            ->paginationMode(PaginationMode::Default)
            ->searchable()
            ->recordActions([])
            ->toolbarActions([]);
    }
}
