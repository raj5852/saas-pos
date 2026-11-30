<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProductStockTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('product_image')
                    ->label('Image')
                    ->disk('public')
                    ->defaultImageUrl('/images/404-product.jpg'),
                TextColumn::make('product_name')
                    ->label('Product')
                    ->description(fn ($record): ?string => filled($record->product_code) ? $record->product_code : null)
                    ->searchable(['product_name', 'product_code'])
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('sale_price')
                    ->label('Price')
                    ->money()
                    ->sortable(),
                TextColumn::make('purchase_cost')
                    ->label('Cost')
                    ->money()
                    ->sortable(),
                TextColumn::make('inventory.purchased_in_text')
                    ->label('Purchased')
                    ->placeholder('—'),
                TextColumn::make('inventory.sold_in_text')
                    ->label('Sold')
                    ->placeholder('—'),
                TextColumn::make('inventory.damaged_in_text')
                    ->label('Damaged')
                    ->placeholder('—'),
                TextColumn::make('inventory.returned_in_text')
                    ->label('Returned')
                    ->placeholder('—'),
                TextColumn::make('inventory.available_stock_in_text')
                    ->label('Available stock')
                    ->placeholder('—'),
                TextColumn::make('inventory.sale_value')
                    ->label('Sell value')
                    ->money()
                    ->placeholder('—'),
                TextColumn::make('inventory.purchase_value')
                    ->label('Purchase value')
                    ->money()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('brand')
                    ->relationship('brand', 'name', hasEmptyOption: true)
                    ->emptyRelationshipOptionLabel('No brand')
                    ->searchable()
                    ->preload(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->defaultSort('created_at')
            ->recordActions([])
            ->toolbarActions([]);
    }
}
