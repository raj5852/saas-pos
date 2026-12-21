<?php

namespace App\Filament\Resources\Damages\Tables;

use App\Models\Damage;
use App\Models\Product;
use App\Models\Setting;
use App\Services\ProductDamageRecorder;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

class DamagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->date()
                    ->sortable(),
                TextColumn::make('product.product_name')
                    ->label(__('Product'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('main_sub_qty_in_text')
                    ->label(__('Damaged qty'))
                    ->label(__('Quantity'))
                    ->searchable(),
                TextColumn::make('productImeis.imei')
                    ->label(__('IMEI'))
                    ->listWithLineBreaks()
                    ->placeholder('—')
                    ->searchable()
                    ->visible(fn (): bool => (bool) Setting::current()->has_imei),

                TextColumn::make('note')
                    ->limit(40)
                    ->toggleable(),
            ])
            ->defaultSort('date', 'desc')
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

                        return $query->where('product_id', (int) $productId);
                    }),
                Filter::make('imei')
                    ->schema([
                        TextInput::make('imei')
                            ->label(__('IMEI')),
                    ])
                    ->visible(fn (): bool => (bool) Setting::current()->has_imei)
                    ->query(function (Builder $query, array $data): Builder {
                        $imei = trim((string) ($data['imei'] ?? ''));

                        if ($imei === '') {
                            return $query;
                        }

                        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $imei);

                        return $query->whereHas(
                            'productImeis',
                            fn (Builder $imeiQuery): Builder => $imeiQuery->where('imei', 'like', "%{$escaped}%"),
                        );
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(fn (): int => Setting::current()->has_imei ? 2 : 1)
            ->deferFilters(false)
            ->recordActions([
                self::makeDeleteAction(DeleteAction::make()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // self::makeDeleteBulkAction(DeleteBulkAction::make()),
                ]),
            ]);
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

    protected static function makeDeleteAction(DeleteAction $action): DeleteAction
    {
        return $action
            ->modalDescription(__('Available stock for this product will be restored.'))
            ->using(
                fn (Damage $record): bool => app(ProductDamageRecorder::class)->deleteRecord($record),
            );
    }

    protected static function makeDeleteBulkAction(DeleteBulkAction $action): DeleteBulkAction
    {
        return $action
            ->modalDescription(__('Available stock for the selected products will be restored.'))
            ->using(function (DeleteBulkAction $bulkAction, Collection $records): void {
                $recorder = app(ProductDamageRecorder::class);
                $isFirstException = true;

                $records->each(static function (Damage $record) use ($recorder, $bulkAction, &$isFirstException): void {
                    try {
                        $recorder->deleteRecord($record) || $bulkAction->reportBulkProcessingFailure();
                    } catch (Throwable $exception) {
                        $bulkAction->reportBulkProcessingFailure();

                        if ($isFirstException) {
                            report($exception);
                            $isFirstException = false;
                        }
                    }
                });
            });
    }
}
