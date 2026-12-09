<?php

namespace App\Filament\Widgets;

use App\Enums\TransitionType;
use App\Filament\Resources\Accounts\AccountResource;
use App\Models\Transition;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentTransitionsTable extends TableWidget
{
    use HasWidgetShield;

    protected static ?int $sort = -8;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 1,
    ];

    public static function recentTransitionsQuery(): Builder
    {
        return Transition::query()
            ->with('account')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(5);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Recent transactions'))
            ->description(__('Latest five account movements'))
            ->query(fn (): Builder => self::recentTransitionsQuery())
            ->columns([
                TextColumn::make('date')
                    ->label(__('Date'))
                    ->date()
                    ->sortable(false),
                TextColumn::make('account.name')
                    ->label(__('Account'))
                    ->placeholder('—'),
                TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->formatStateUsing(fn (TransitionType $state): string => match ($state) {
                        TransitionType::OpeningBalance => 'Opening',
                        TransitionType::Received => 'Received',
                        TransitionType::Spent => 'Spent',
                    })
                    ->color(fn (TransitionType $state): string => match ($state) {
                        TransitionType::Received => 'success',
                        TransitionType::Spent => 'danger',
                        TransitionType::OpeningBalance => 'gray',
                    }),
                TextColumn::make('amount')
                    ->label(__('Amount'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd(),
            ])
            ->defaultSort('date', 'desc')
            ->paginated(false)
            ->searchable(false)
            ->headerActions([
                Action::make('viewAccounts')
                    ->label(__('All accounts'))
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->url(AccountResource::getUrl('index')),
            ]);
    }
}
