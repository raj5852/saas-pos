<?php

namespace App\Filament\Resources\Suppliers\Tables;

use App\Models\Supplier;
use App\Models\SupplierLedger;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SupplierLedgerTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('supplier.name')
                    ->label(__('Supplier')),
                TextColumn::make('date')
                    ->label(__('Date'))
                    ->date(),
                TextColumn::make('particulars')
                    ->label(__('Particulars'))
                    ->state(fn (SupplierLedger $record): string => $record->particulars()),
                TextColumn::make('debit')
                    ->label(__('Debit'))
                    ->state(fn (SupplierLedger $record): string => $record->debitLabel())
                    ->alignEnd(),
                TextColumn::make('credit')
                    ->label(__('Credit'))
                    ->state(fn (SupplierLedger $record): string => $record->creditLabel())
                    ->alignEnd(),
                TextColumn::make('balance')
                    ->label(__('Balance'))
                    ->state(fn (SupplierLedger $record): string => $record->balanceLabel())
                    ->color(fn (SupplierLedger $record): string => $record->balanceColor())
                    ->alignEnd(),
            ])
            ->filters([
                SelectFilter::make('supplier')
                    ->label(__('Supplier'))
                    ->options(fn (): array => self::supplierOptions())
                    ->optionsLimit(30)
                    ->getSearchResultsUsing(fn (?string $search): array => self::supplierOptions($search))
                    ->getOptionLabelUsing(fn (?string $value): ?string => filled($value)
                        ? Supplier::query()->where('uuid', $value)->value('name')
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
                            'supplier',
                            fn (Builder $supplierQuery): Builder => $supplierQuery->where('uuid', $uuid),
                        );
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->defaultKeySort(false)
            ->paginated([10, 25, 50]);
    }

    /**
     * @return array<string, string>
     */
    public static function supplierOptions(?string $search = null, bool $excludingDefault = false): array
    {
        return Supplier::query()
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
