<?php

namespace App\Filament\Resources\Damages\Tables;

use App\Models\Damage;
use App\Services\ProductDamageRecorder;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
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
                    ->label('Product')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('main_sub_qty_in_text')
                    ->label('Damaged qty')
                    ->label('Quantity')
                    ->searchable(),

                TextColumn::make('note')
                    ->limit(40)
                    ->toggleable(),
            ])
            ->defaultSort('date', 'desc')
            ->filters([
                //
            ])
            ->recordActions([
                self::makeDeleteAction(DeleteAction::make()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // self::makeDeleteBulkAction(DeleteBulkAction::make()),
                ]),
            ]);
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
