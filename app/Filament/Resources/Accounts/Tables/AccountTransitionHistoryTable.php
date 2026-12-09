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
                    ->label(__('Date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('amount')
                    ->label(__('Amount'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable(),
                TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->formatStateUsing(fn (TransitionType $state): string => match ($state) {
                        TransitionType::OpeningBalance => __('Opening Balance'),
                        TransitionType::Received => __('Received'),
                        TransitionType::Spent => __('Spent / Withdraw'),
                    }),
                TextColumn::make('note')
                    ->label(__('Note'))
                    ->placeholder('—')
                    ->wrap(),
            ])
            ->defaultSort('date', 'desc')
            ->paginated([10, 25, 50]);
    }
}
