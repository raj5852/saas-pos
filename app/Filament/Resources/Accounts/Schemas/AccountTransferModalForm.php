<?php

namespace App\Filament\Resources\Accounts\Schemas;

use App\Models\Account;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class AccountTransferModalForm
{
    /**
     * @return array<int, Component|Field>
     */
    public static function forTransfer(Account $fromAccount): array
    {
        return [
            Section::make('Transfer')
                ->description('Move funds from this account to another account.')
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->schema([
                    Select::make('to_account_id')
                        ->label('To account')
                        ->required()
                        ->searchable()
                        ->preload()
                        ->options(fn (): array => Account::query()
                            ->whereKeyNot($fromAccount->getKey())
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all()),
                    TextInput::make('amount')
                        ->label('Amount')
                        ->required()
                        ->numeric()
                        ->inputMode('decimal')
                        ->minValue(0.01)
                        ->maxValue(9999999999.99)
                        ->step(0.01)
                        ->prefix('৳')
                        ->autofocus(),
                    Textarea::make('note')
                        ->label('Note')
                        ->rows(3)
                        ->maxLength(65535)
                        ->columnSpanFull(),
                ])
                ->columns(1)
                ->columnSpanFull(),
        ];
    }
}
