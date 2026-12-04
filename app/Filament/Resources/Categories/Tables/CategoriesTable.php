<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Models\Category;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('products_count')
                    ->label('Products')
                    ->counts('products')
                    ->numeric()
                    ->sortable(),
                ImageColumn::make('image')
                    ->disk('public')
                    ->square()
                    ->imageHeight(40)
                    ->defaultImageUrl(asset('images/404-product.jpg')),
            ])
            ->defaultSort('name')
            ->filters([
                //
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    self::makeDeleteAction(DeleteAction::make()),
                ])
                    ->label('Actions')
                    ->button()
                    ->size('sm')
                    ->icon(Heroicon::OutlinedCog6Tooth),
            ]);
    }

    public static function makeDeleteAction(DeleteAction $action): DeleteAction
    {
        return $action
            ->successNotification(null)
            ->using(function (Category $record): bool {
                $refusal = $record->deleteRefusal();

                if ($refusal !== null) {
                    Notification::make()
                        ->title('Cannot delete category')
                        ->body($refusal)
                        ->danger()
                        ->send();

                    return false;
                }

                $record->delete();

                Notification::make()
                    ->title('Category deleted')
                    ->success()
                    ->send();

                return true;
            });
    }
}
