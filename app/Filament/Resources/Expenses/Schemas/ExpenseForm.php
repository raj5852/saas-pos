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
                Section::make(__('Expense details'))
                    ->description(__('What you paid for and when.'))
                    ->icon(Heroicon::OutlinedReceiptPercent)
                    ->columns(2)
                    ->schema([
                        TextInput::make('expense_name')
                            ->label(__('Expense name'))
                            ->placeholder(__('e.g. Shop rent'))
                            ->required()
                            ->maxLength(255)
                            ->autofocus()
                            ->columnSpanFull(),
                        DatePicker::make('expense_date')
                            ->label(__('Date'))
                            ->default(today())
                            ->native(false)
                            ->required()
                            ->maxDate(today()),
                        Select::make('expense_category_id')
                            ->label(__('Category'))
                            ->placeholder(__('Select category'))
                            ->relationship('expenseCategory', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->native(false),
                        TextInput::make('expense_amount')
                            ->label(__('Amount'))
                            ->required()
                            ->numeric()
                            ->inputMode('decimal')
                            ->minValue(0.01)
                            ->maxValue(9999999999.99)
                            ->step(0.01)
                            ->prefix(fn (): string => Setting::currencyName())
                            ->columnSpanFull(),
                    ]),
                Section::make(__('Payment'))
                    ->description(__('Cash leaves this account when you save.'))
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->columns(1)
                    ->schema([
                        Select::make('account_id')
                            ->label(__('Account'))
                            ->placeholder(__('Select account'))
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
                            ->label(__('Note'))
                            ->placeholder(__('Optional details for your records'))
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

        return __('Current balance: :balance', ['balance' => money((float) $balance)]);
    }
}
