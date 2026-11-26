<?php

namespace App\Filament\Resources\Owners\Tables;

use App\Models\Owner;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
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
                    ->money(),
                TextColumn::make('withdrawn')
                    ->money(),
                TextColumn::make('balance')
                    ->label('Balance')
                    ->state(fn (Owner $record): float => (float) $record->invested - (float) $record->withdrawn)
                    ->money(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // DeleteBulkAction::make(),
                ]),
            ]);
    }
}
