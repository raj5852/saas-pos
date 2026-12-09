<?php

namespace App\Filament\Resources\Expenses\Schemas;

use App\Models\Account;
use App\Models\Setting;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Expense details')
                    ->description('What you paid for and when.')
                    ->icon(Heroicon::OutlinedReceiptPercent)
                    ->columns(2)
                    ->schema([
                        TextInput::make('expense_name')
                            ->label('Expense name')
                            ->placeholder('e.g. Shop rent')
                            ->required()
                            ->maxLength(255)
                            ->autofocus()
                            ->columnSpanFull(),
                        DatePicker::make('expense_date')
                            ->label('Date')
                            ->default(today())
                            ->native(false)
                            ->required()
                            ->maxDate(today()),
                        Select::make('expense_category_id')
                            ->label('Category')
                            ->placeholder('Select category')
                            ->relationship('expenseCategory', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->native(false),
                        TextInput::make('expense_amount')
                            ->label('Amount')
                            ->required()
                            ->numeric()
                            ->inputMode('decimal')
                            ->minValue(0.01)
                            ->maxValue(9999999999.99)
                            ->step(0.01)
                            ->prefix(fn (): string => Setting::currencyName())
                            ->columnSpanFull(),
                    ]),
                Section::make('Payment')
                    ->description('Cash leaves this account when you save.')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->columns(1)
                    ->schema([
                        Select::make('account_id')
                            ->label('Account')
                            ->placeholder('Select account')
                            ->relationship(
                                name: 'account',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn ($query) => $query->enabled()->orderBy('name'),
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->native(false)
                            ->live()
                            ->helperText(fn (Get $get): ?string => self::accountBalanceHint($get('account_id'))),
                        Textarea::make('expense_note')
                            ->label('Note')
                            ->placeholder('Optional details for your records')
                            ->rows(3)
                            ->maxLength(1000),
                    ]),
            ]);
    }

    private static function accountBalanceHint(mixed $accountId): ?string
    {
        if (blank($accountId) || ! ctype_digit((string) $accountId)) {
            return null;
        }

        $balance = Account::query()->whereKey((int) $accountId)->value('current_balance');

        if ($balance === null) {
            return null;
        }

        return 'Current balance: '.money((float) $balance);
    }
}
