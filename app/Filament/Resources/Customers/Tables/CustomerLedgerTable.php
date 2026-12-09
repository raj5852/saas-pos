<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Models\Customer;
use App\Models\CustomerLedger;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CustomerLedgerTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('customer.name')
                    ->label(__('Customer')),
                TextColumn::make('date')
                    ->label(__('Date'))
                    ->date(),
                TextColumn::make('particulars')
                    ->label(__('Particulars'))
                    ->state(fn (CustomerLedger $record): string => $record->particulars()),
                TextColumn::make('debit')
                    ->label(__('Debit'))
                    ->state(fn (CustomerLedger $record): string => $record->debitLabel())
                    ->alignEnd(),
                TextColumn::make('credit')
                    ->label(__('Credit'))
                    ->state(fn (CustomerLedger $record): string => $record->creditLabel())
                    ->alignEnd(),
                TextColumn::make('balance')
                    ->label(__('Balance'))
                    ->state(fn (CustomerLedger $record): string => $record->balanceLabel())
                    ->color(fn (CustomerLedger $record): string => $record->balanceColor())
                    ->alignEnd(),
            ])
            ->filters([
                SelectFilter::make('customer')
                    ->label(__('Customer'))
                    ->options(fn (): array => self::customerOptions())
                    ->optionsLimit(30)
                    ->getSearchResultsUsing(fn (?string $search): array => self::customerOptions($search))
                    ->getOptionLabelUsing(fn (?string $value): ?string => filled($value)
                        ? Customer::query()->where('uuid', $value)->value('name')
                        : null)
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->query(function (Builder $query, array $data): Builder {
                        $uuid = $data['value'] ?? null;

                        if (blank($uuid)) {
                            return $query;
                        }

                        return $query->whereHas(
                            'customer',
                            fn (Builder $customerQuery): Builder => $customerQuery->where('uuid', $uuid),
                        );
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->defaultKeySort(false)
            ->paginated([10, 25, 50]);
    }

    /**
     * @return array<string, string>
     */
    public static function customerOptions(?string $search = null, bool $excludingDefault = false): array
    {
        return Customer::query()
            ->when($excludingDefault, fn (Builder $query): Builder => $query->excludingDefault())
            ->when(
                filled($search),
                fn (Builder $query): Builder => $query->where('name', 'like', '%'.$search.'%'),
            )
            ->orderBy('name')
            ->limit(30)
            ->pluck('name', 'uuid')
            ->all();
    }
}
