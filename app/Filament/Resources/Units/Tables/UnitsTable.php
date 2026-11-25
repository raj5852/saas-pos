<?php

namespace App\Filament\Resources\Units\Tables;

use App\Models\Unit;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UnitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('relatedUnit'))
            ->columns([
                TextColumn::make('unit_name')
                    ->label('Unit name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('relatedUnit.unit_name')
                    ->label('Related To')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('operator')
                    ->label('Related Sign')
                    ->placeholder('—'),
                TextColumn::make('related_by_value')
                    ->label('Related By')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('result')
                    ->label('Result')
                    ->state(fn (Unit $record): string => $record->subunitResult() ?? '—'),
            ])
            ->defaultSort('created_at')
            ->filters([
                //
            ])
            ->recordActions([
                DeleteAction::make(),

            ]);
    }
}
