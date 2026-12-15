<?php

namespace App\Filament\Resources\Accounts\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('Account Name'))
                    ->required(),
                TextInput::make('opening_balance')
                    ->hiddenOn('edit')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(9999999999.99)
                    ->default(0),

            ]);
    }
}
