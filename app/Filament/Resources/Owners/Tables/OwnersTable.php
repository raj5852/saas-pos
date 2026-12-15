<?php

namespace App\Filament\Resources\Owners\Tables;

use App\Models\Owner;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OwnersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('mobile')
                    ->searchable(),
                TextColumn::make('address')
                    ->limit(40)
                    ->searchable(),
                TextColumn::make('invested')
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state)),
                TextColumn::make('withdrawn')
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state)),
                TextColumn::make('balance')
                    ->label(__('Balance'))
                    ->state(fn (Owner $record): float => (float) $record->invested - (float) $record->withdrawn)
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : signedMoney((float) $state)),
            ])
            ->filters([
                //
            ])
            ->recordActions([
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
            ->using(function (Owner $record): bool {
                if (! $record->canDelete()) {
                    Notification::make()
                        ->title(__('Cannot delete owner'))
                        ->body(__('This owner has invested or withdrawn funds.'))
                        ->danger()
                        ->send();

                    return false;
                }

                $record->delete();

                Notification::make()
                    ->title(__('Owner deleted'))
                    ->success()
                    ->send();

                return true;
            });
    }
}
