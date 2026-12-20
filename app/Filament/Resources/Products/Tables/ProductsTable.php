<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Actions\CurrentPageFilamentExportHeaderAction;
use App\Models\Product;
use Barryvdh\DomPDF\PDF;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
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

class ProductsTable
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
            TextColumn::make('product_code')
                ->label(__('Code'))
                ->searchable()
                ->sortable(),
            TextColumn::make('product_name')
                ->label(__('Name'))
                ->wrap()
                ->searchable()
                ->sortable(),
            TextColumn::make('category.name')
                ->label(__('Category'))
                ->searchable()
                ->sortable(),
            TextColumn::make('brand.name')
                ->label(__('Brand'))
                ->placeholder('—')
                ->searchable()
                ->sortable(),
            TextColumn::make('sale_price')
                ->label(__('Price'))
                ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                ->sortable(),
            TextColumn::make('purchase_cost')
                ->label(__('Cost'))
                ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                ->sortable(),
            TextColumn::make('product_details')
                ->label(__('Details'))
                ->placeholder('—')
                ->limit(40)
                ->wrap(),
        ];
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::columns())
            ->defaultSort('id', 'desc')
            ->filters([
                self::textContainsFilter('product_code', 'Product code'),
                self::textContainsFilter('product_name', 'Product name'),
                SelectFilter::make('category')
                    ->label(__('Category'))
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('brand')
                    ->label(__('Brand'))
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload(),
                self::textContainsFilter('product_details', 'Product details'),
            ], layout: FiltersLayout::AboveContent)
            ->headerActions([
                CurrentPageFilamentExportHeaderAction::make('export')
                    ->label(__('Export PDF'))
                    ->fileName('products')
                    ->defaultFormat('pdf')
                    ->disableAdditionalColumns()
                    ->defaultPageOrientation('landscape')
                    ->modifyPdfWriter(fn (PDF $writer): PDF => $writer->setPaper('a4', 'landscape'))
                    ->disableTableColumns()
                    ->withColumns(self::exportColumns()),
            ])
            ->recordActions([
                Action::make('view')
                    ->label(__('View'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalHeading(fn (Product $record): string => $record->product_name)
                    ->modalWidth(Width::ThreeExtraLarge)
                    ->modalContent(fn (Product $record) => view('filament.resources.products.product-details-modal', [
                        'product' => $record->loadMissing(['category', 'brand', 'inventory']),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Close')),
                EditAction::make(),
                self::makeDeleteAction(DeleteAction::make()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function makeDeleteAction(DeleteAction $action): DeleteAction
    {
        return $action
            ->successNotification(null)
            ->using(function (Product $record): bool {
                $refusal = $record->deleteRefusal();

                if ($refusal !== null) {
                    Notification::make()
                        ->title(__('Cannot delete product'))
                        ->body(__($refusal))
                        ->danger()
                        ->send();

                    return false;
                }

                $record->delete();

                Notification::make()
                    ->title(__('Product deleted'))
                    ->success()
                    ->send();

                return true;
            });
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
