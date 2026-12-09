<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\CurrentMonthReport;
use App\Models\Expense;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class CurrentMonthExpensesTable extends TableWidget
{
    use HasWidgetShield;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Expense'))
            ->query(function (): Builder {
                $query = Expense::query()
                    ->with('expenseCategory');

                return CurrentMonthReport::whereMonth($query, 'expense_date')
                    ->orderByDesc('expense_date')
                    ->orderByDesc('id');
            })
            ->columns([
                TextColumn::make('expense_name')
                    ->label(__('Expense'))
                    ->wrap(),
                TextColumn::make('expenseCategory.name')
                    ->label(__('Category'))
                    ->placeholder('—'),
                TextColumn::make('expense_amount')
                    ->label(__('Amount'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd()
                    ->summarize(Sum::make()->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))),
            ])
            ->defaultPaginationPageOption(10)
            ->paginated([10, 25, 50])
            ->paginationMode(PaginationMode::Default)
            ->searchable(false)
            ->toolbarActions([]);
    }
}
