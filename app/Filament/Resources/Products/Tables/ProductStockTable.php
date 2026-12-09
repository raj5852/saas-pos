<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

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
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable(),
                TextColumn::make('purchase_cost')
                    ->label('Cost')
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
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
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->placeholder('—'),
                TextColumn::make('inventory.purchase_value')
                    ->label('Purchase value')
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('product')
                    ->label('Product')
                    ->placeholder('Select a product')
                    ->options(fn (): array => self::productOptions())
                    ->optionsLimit(30)
                    ->getSearchResultsUsing(fn (?string $search): array => self::productOptions($search))
                    ->getOptionLabelUsing(fn (?string $value): ?string => filled($value)
                        ? Product::query()->whereKey($value)->value('product_name')
                        : null)
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->query(function (Builder $query, array $data): Builder {
                        $productId = $data['value'] ?? null;

                        if (blank($productId) || ! ctype_digit((string) $productId)) {
                            return blank($productId) ? $query : $query->whereKey(0);
                        }

                        return $query->whereKey((int) $productId);
                    }),
                self::textContainsFilter('product_code', 'Product code'),
                self::textContainsFilter('product_name', 'Product name'),
                SelectFilter::make('category')
                    ->label('Category')
                    ->placeholder('Select category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload()
                    ->native(false),
                SelectFilter::make('brand')
                    ->label('Brand')
                    ->placeholder('Select brand')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload()
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(5)
            ->deferFilters(false)
            ->defaultSort('created_at')
            ->recordActions([])
            ->toolbarActions([]);
    }

    /**
     * @return array<int|string, string>
     */
    private static function productOptions(?string $search = null): array
    {
        return Product::query()
            ->when(
                filled($search),
                fn (Builder $query): Builder => $query->where(function (Builder $query) use ($search): void {
                    $query->where('product_name', 'like', '%'.$search.'%')
                        ->orWhere('product_code', 'like', '%'.$search.'%');
                }),
            )
            ->orderBy('product_name')
            ->limit(30)
            ->pluck('product_name', 'id')
            ->all();
    }

    private static function textContainsFilter(string $column, string $label): Filter
    {
        return Filter::make($column)
            ->schema([
                TextInput::make('value')
                    ->label($label)
                    ->placeholder($label)
                    ->live(onBlur: true),
            ])
            ->query(fn (Builder $query, array $data): Builder => $query->containing($column, $data['value'] ?? null))
            ->indicateUsing(function (array $state) use ($label): array {
                if (blank($state['value'] ?? null)) {
                    return [];
                }

                return [Indicator::make($label.': '.trim((string) $state['value']))];
            });
    }
}
