<?php

namespace App\Filament\Resources\Suppliers\Schemas;

use App\Models\Setting;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class SupplierForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Supplier'))
                    ->description(__('Name and how to reach this supplier.'))
                    ->icon(Heroicon::OutlinedUser)
                    ->columns(2)
                    ->columnSpan(fn (string $operation): array|int => $operation === 'edit' ? ['default' => 'full'] : 1)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->autofocus(),
                        TextInput::make('email')
                            ->label(__('Email address'))
                            ->email()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label(__('Phone'))
                            ->tel()
                            ->maxLength(255),
                        Textarea::make('address')
                            ->rows(3)
                            ->columnSpanFull(),
                        Textarea::make('note')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make(__('Opening balances'))
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->columns(2)
                    ->schema([
                        TextInput::make('opening_payable')
                            ->label(__('Opening payable'))
                            ->helperText('আগের বাকি। এই টাকা দোকানদার সাপ্লায়ারকে দেবে।')
                            ->dehydrated(false)
                            ->numeric()
                            ->inputMode('decimal')
                            ->minValue(0)
                            ->maxValue(9999999999.99)
                            ->step(0.01)
                            ->default(0)
                            ->required()
                            ->prefix(fn (): string => Setting::currencyName()),
                        TextInput::make('opening_receivable')
                            ->label(__('Opening receivable'))
                            ->helperText('অগ্রিম। দোকানদার সাপ্লায়ার এর কাছে  জমা দিয়েছে')
                            ->dehydrated(false)
                            ->numeric()
                            ->inputMode('decimal')
                            ->minValue(0)
                            ->maxValue(9999999999.99)
                            ->step(0.01)
                            ->default(0)
                            ->required()
                            ->prefix(fn (): string => Setting::currencyName()),

                    ])
                    ->hiddenOn('edit'),
            ]);
    }
}
