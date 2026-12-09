<?php

namespace App\Filament\Widgets;

use App\Enums\TransitionType;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Transition;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TodayCustomerReceiptsTable extends TableWidget
{
    use HasWidgetShield;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $orderMorph = (new Order)->getMorphClass();
        $customerMorph = (new Customer)->getMorphClass();

        return $table
            ->heading(__('Receive from customer'))
            ->query(fn (): Builder => Transition::query()
                ->whereDate('date', now()->toDateString())
                ->where('type', TransitionType::Received)
                ->where(function (Builder $query) use ($orderMorph, $customerMorph): void {
                    $query
                        ->where('transitionable_type', $orderMorph)
                        ->orWhere('transitionable_type', $customerMorph);
                })
                ->with([
                    'transitionable' => fn ($query) => $query->morphWith([
                        Order::class => ['customer'],
                    ]),
                ])
                ->orderByDesc('date')
                ->orderByDesc('id'))
            ->columns([
                TextColumn::make('customer_name')
                    ->label(__('Customer'))
                    ->state(function (Transition $record): string {
                        $related = $record->transitionable;

                        if ($related instanceof Order) {
                            return $related->customer?->name ?? '—';
                        }

                        if ($related instanceof Customer) {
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
