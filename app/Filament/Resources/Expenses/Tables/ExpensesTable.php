<?php

namespace App\Filament\Resources\Expenses\Tables;

use App\Models\Expense;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ExpensesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['expenseCategory', 'account']))
            ->columns([
                TextColumn::make('expense_date')
                    ->label(__('Date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('expense_name')
                    ->label(__('Expense'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('expenseCategory.name')
                    ->label(__('Category'))
                    ->placeholder('—')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('account.name')
                    ->label(__('Account'))
                    ->placeholder('—')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('expense_amount')
                    ->label(__('Amount'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable(),
                TextColumn::make('expense_note')
                    ->label(__('Note'))
                    ->placeholder('—')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->wrap(),
            ])
            ->defaultSort('expense_date', 'desc')
            ->filters([
                SelectFilter::make('expense_category_id')
                    ->label(__('Category'))
                    ->placeholder(__('Select category'))
                    ->relationship('expenseCategory', 'name')
                    ->searchable()
                    ->preload()
                    ->native(false),
                SelectFilter::make('account_id')
                    ->label(__('Account'))
                    ->placeholder(__('Select account'))
                    ->relationship('account', 'name')
                    ->searchable()
                    ->preload()
                    ->native(false),
                self::expenseDateFilter('start_date', 'Start date', '>='),
                self::expenseDateFilter('end_date', 'End date', '<='),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(4)
            ->deferFilters(false)
            ->recordActions([
                ActionGroup::make([
                    // EditAction::make(),
                    DeleteAction::make()
                        ->successNotification(null)
                        ->using(function (Expense $record): bool {
                            $record->void();

                            Notification::make()
                                ->title(__('Expense deleted'))
                                ->success()
                                ->send();

                            return true;
                        }),
                ])
                    ->label(__('Actions'))
                    ->button()
                    ->size('sm')
                    ->icon(Heroicon::OutlinedCog6Tooth),
            ]);
    }

    private static function expenseDateFilter(string $name, string $label, string $operator): Filter
    {
        return Filter::make($name)
            ->schema([
                DatePicker::make('date')
                    ->label(__($label))
                    ->placeholder(__($label))
                    ->native(false),
            ])
            ->query(function (Builder $query, array $data) use ($operator): Builder {
                $date = self::filterDate($data['date'] ?? null);

                if ($date === null) {
                    return $query;
                }

                return $query->whereDate('expense_date', $operator, $date);
            });
    }

    private static function filterDate(mixed $value): ?string
    {
        if (! is_string($value) || blank($value)) {
            return null;
        }

        foreach (['Y-m-d', 'Y-m-d H:i:s'] as $format) {
            $parsed = \DateTimeImmutable::createFromFormat('!'.$format, $value);

            if ($parsed !== false && $parsed->format($format) === $value) {
                return $parsed->format('Y-m-d');
            }
        }

        return null;
    }
}
