<?php

namespace App\Filament\Resources\Accounts\Tables;

use App\Enums\TransitionType;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AccountTransitionHistoryTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->label('Date')
                    ->date()
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('Amount')
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (TransitionType $state): string => match ($state) {
                        TransitionType::OpeningBalance => 'Opening Balance',
                        TransitionType::Received => 'Received',
                        TransitionType::Spent => 'Spent / Withdraw',
                    }),
                TextColumn::make('note')
                    ->label('Note')
                    ->placeholder('—')
                    ->wrap(),
            ])
            ->defaultSort('date', 'desc')
            ->paginated([10, 25, 50]);
    }
}
