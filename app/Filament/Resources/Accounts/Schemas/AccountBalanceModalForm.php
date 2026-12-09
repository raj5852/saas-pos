<?php

namespace App\Filament\Resources\Accounts\Schemas;

use App\Models\Owner;
use App\Models\Setting;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class AccountBalanceModalForm
{
    /**
     * @return array<int, Component|Field>
     */
    public static function forDeposit(): array
    {
        return self::section(
            title: __('Deposit'),
            description: __('Record money added to this account from an owner.'),
            icon: Heroicon::OutlinedBanknotes,
        );
    }

    /**
     * @return array<int, Component|Field>
     */
    public static function forWithdraw(): array
    {
        return self::section(
            title: __('Withdrawal'),
            description: __('Record money taken out of this account for an owner.'),
            icon: Heroicon::OutlinedArrowDownCircle,
        );
    }

    /**
     * @return array<int, Component|Field>
     */
    private static function section(string $title, string $description, Heroicon $icon): array
    {
        return [
            Section::make($title)
                ->description($description)
                ->icon($icon)
                ->schema(self::fields())
                ->columns(1)
                ->columnSpanFull(),
        ];
    }

    /**
     * @return array<int, Field>
     */
    private static function fields(): array
    {
        return [
            TextInput::make('amount')
                ->label(__('Amount'))
                ->required()
                ->numeric()
                ->inputMode('decimal')
                ->minValue(0.01)
                ->maxValue(9999999999.99)
                ->step(0.01)
                ->prefix(fn (): string => Setting::currencyName())
                ->autofocus(),
            Select::make('owner_id')
                ->label(__('Owner'))
                ->required()
                ->searchable()
                ->preload()
                ->options(fn (): array => Owner::query()
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all()),
            Textarea::make('note')
                ->label(__('Note'))
                ->rows(3)
                ->maxLength(65535)
                ->columnSpanFull(),
        ];
    }
}
