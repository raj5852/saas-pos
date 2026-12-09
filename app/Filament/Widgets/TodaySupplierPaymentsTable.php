<?php

namespace App\Filament\Widgets;

use App\Enums\TransitionType;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Transition;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TodaySupplierPaymentsTable extends TableWidget
{
    use HasWidgetShield;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $purchaseMorph = (new Purchase)->getMorphClass();
        $supplierMorph = (new Supplier)->getMorphClass();

        return $table
            ->heading(__('Pay to supplier'))
            ->query(fn (): Builder => Transition::query()
                ->whereDate('date', now()->toDateString())
                ->where('type', TransitionType::Spent)
                ->where(function (Builder $query) use ($purchaseMorph, $supplierMorph): void {
                    $query
                        ->where('transitionable_type', $purchaseMorph)
                        ->orWhere('transitionable_type', $supplierMorph);
                })
                ->with([
                    'transitionable' => fn ($query) => $query->morphWith([
                        Purchase::class => ['supplier'],
                    ]),
                ])
                ->orderByDesc('date')
                ->orderByDesc('id'))
            ->columns([
                TextColumn::make('supplier_name')
                    ->label(__('Supplier'))
                    ->state(function (Transition $record): string {
                        $related = $record->transitionable;

                        if ($related instanceof Purchase) {
                            return $related->supplier?->name ?? '—';
                        }

                        if ($related instanceof Supplier) {
                            return $related->name;
                        }

                        return '—';
                    }),
                TextColumn::make('date')
                    ->label(__('Payment date'))
                    ->date(),
                TextColumn::make('amount')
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
