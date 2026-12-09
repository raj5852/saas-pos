<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Customer;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use UnitEnum;

class CustomerDueReport extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable {
        makeTable as makeBaseTable;
    }
    use TranslatesNavigation;

    protected static ?string $slug = 'customer-due-report';

    protected static ?string $navigationLabel = 'Customer Due Report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 6;

    #[Url(as: 'reordering')]
    #[Locked]
    public bool $isTableReordering = false;

    /**
     * @var array<string, mixed>|null
     */
    #[Url(as: 'filters')]
    public ?array $tableFilters = null;

    #[Url(as: 'grouping')]
    public ?string $tableGrouping = null;

    /**
     * @var ?string
     */
    #[Url(as: 'search')]
    public $tableSearch = '';

    #[Url(as: 'sort')]
    public ?string $tableSort = null;

    public function getTitle(): string|Htmlable
    {
        return __('Customer Due Report');
    }

    public static function dueCustomersQuery(): Builder
    {
        return Customer::query()
            ->excludingDefault()
            ->withSum('orders as sale_due', 'due')
            ->where(function (Builder $query): void {
                $query->where('wallet_balance', '>', 0)
                    ->orWhereHas('orders', fn (Builder $orders): Builder => $orders->where('due', '>', 0));
            })
            ->orderByDesc('sale_due')
            ->orderBy('name');
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => self::dueCustomersQuery())
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('Email'))
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('phone')
                    ->label(__('Phone'))
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('address')
                    ->label(__('Address'))
                    ->searchable()
                    ->limit(40)
                    ->placeholder('—'),
                TextColumn::make('invoice_due')
                    ->label(__('Invoice due'))
                    ->state(fn (Customer $record): float => $record->saleDue())
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd()
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderBy('sale_due', $direction);
                    }),
                TextColumn::make('direct_due')
                    ->label(__('Direct due'))
                    ->state(fn (Customer $record): float => $record->directDue())
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd(),
                TextColumn::make('total_due')
                    ->label(__('Total due'))
                    ->state(fn (Customer $record): float => $record->totalDue())
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->alignEnd()
                    ->color(fn (Customer $record): string => $record->totalDue() > 0 ? 'danger' : 'gray'),
            ])
            ->defaultPaginationPageOption(25)
            ->paginated([10, 25, 50])
            ->paginationMode(PaginationMode::Default)
            ->searchable()
            ->toolbarActions([]);
    }

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                EmbeddedTable::make(),
            ]);
    }
}
