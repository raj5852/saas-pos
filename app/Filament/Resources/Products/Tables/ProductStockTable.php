<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use App\Models\ProductImei;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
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
    /**
     * @return array<int, ImageColumn|TextColumn>
     */
    public static function columns(): array
    {
        return [
            ImageColumn::make('product_image')
                ->label(__('Image'))
                ->disk('public')
                ->defaultImageUrl('/images/404-product.jpg'),
            ...self::exportColumns(),
        ];
    }

    /**
     * @return array<int, TextColumn>
     */
    public static function exportColumns(): array
    {
        return [
            TextColumn::make('product_name')
                ->label(__('Product'))
                ->description(fn ($record): ?string => filled($record->product_code) ? $record->product_code : null)
                ->searchable(['product_name', 'product_code'])
                ->sortable(),
            TextColumn::make('category.name')
                ->label(__('Category'))
                ->sortable()
                ->searchable(),
            TextColumn::make('sale_price')
                ->label(__('Price'))
                ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                ->sortable(),
            TextColumn::make('purchase_cost')
                ->label(__('Cost'))
                ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                ->sortable(),
            TextColumn::make('inventory.purchased_in_text')
                ->label(__('Purchased'))
                ->placeholder('—'),
            TextColumn::make('inventory.sold_in_text')
                ->label(__('Sold'))
                ->placeholder('—'),
            TextColumn::make('inventory.damaged_in_text')
                ->label(__('Damaged'))
                ->placeholder('—'),
            TextColumn::make('inventory.returned_in_text')
                ->label(__('Returned'))
                ->placeholder('—'),
            TextColumn::make('inventory.available_stock_in_text')
                ->label(__('Available stock'))
                ->placeholder('—'),
            TextColumn::make('inventory.sale_value')
                ->label(__('Sell value'))
                ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                ->placeholder('—'),
            TextColumn::make('inventory.purchase_value')
                ->label(__('Purchase value'))
                ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                ->placeholder('—'),
        ];
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::columns())
            ->filters([
                SelectFilter::make('product')
                    ->label(__('Product'))
                    ->placeholder(__('Select a product'))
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
                    ->label(__('Category'))
                    ->placeholder(__('Select category'))
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload()
                    ->native(false),
                SelectFilter::make('brand')
                    ->label(__('Brand'))
                    ->placeholder(__('Select brand'))
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload()
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(5)
            ->deferFilters(false)
            ->defaultSort('created_at')
            ->recordActions([
                Action::make('viewImei')
                    ->label(__('View IMEI'))
                    ->button()
                    ->icon(Heroicon::OutlinedDevicePhoneMobile)
                    ->color('gray')
                    ->visible(fn (Product $record): bool => (bool) $record->has_imei)
                    ->modalHeading(fn (Product $record): string => $record->product_name)
                    ->modalWidth(Width::Large)
                    ->modalContent(fn (Product $record) => view('filament.resources.products.product-unsold-imeis-modal', [
                        'imeis' => ProductImei::query()
                            ->where('product_id', $record->id)
                            ->unsold()
                            ->orderBy('imei')
                            ->pluck('imei')
                            ->all(),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Close')),
            ])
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
                    ->label(__($label))
                    ->placeholder(__($label))
                    ->live(onBlur: true),
            ])
            ->query(fn (Builder $query, array $data): Builder => $query->containing($column, $data['value'] ?? null))
            ->indicateUsing(function (array $state) use ($label): array {
                if (blank($state['value'] ?? null)) {
                    return [];
                }

                return [Indicator::make(__($label).': '.trim((string) $state['value']))];
            });
    }
}
