<?php

namespace App\Filament\Widgets;

use App\Enums\TransitionType;
use App\Filament\Pages\SummaryReport;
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

class SummaryCustomerReceiptsTable extends TableWidget
{
    use HasWidgetShield;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    public string $rangeStart;

    public string $rangeEnd;

    public function table(Table $table): Table
    {
        $orderMorph = (new Order)->getMorphClass();
        $customerMorph = (new Customer)->getMorphClass();

        return $table
            ->heading(__('Receive from customer'))
            ->query(function () use ($orderMorph, $customerMorph): Builder {
                $query = Transition::query()
                    ->where('type', TransitionType::Received)
                    ->where(function (Builder $inner) use ($orderMorph, $customerMorph): void {
                        $inner
                            ->where('transitionable_type', $orderMorph)
                            ->orWhere('transitionable_type', $customerMorph);
                    })
                    ->with([
                        'transitionable' => fn ($morphQuery) => $morphQuery->morphWith([
                            Order::class => ['customer'],
                        ]),
                    ]);

                return SummaryReport::whereBetweenDates($query, 'date', $this->rangeStart, $this->rangeEnd)
                    ->orderByDesc('date')
                    ->orderByDesc('id');
            })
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
