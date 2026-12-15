<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Product;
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

class TopProductsAllTimeReport extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable {
        makeTable as makeBaseTable;
    }
    use TranslatesNavigation;

    protected static ?string $slug = 'top-products-all-time-report';

    protected static ?string $navigationLabel = 'Top Products (All Time)';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 11;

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
        return __('Top Products (All Time)');
    }

    /**
     * @return Builder<Product>
     */
    public static function topProductsAllTimeQuery(): Builder
    {
        $query = Product::query()
            ->whereHas('orderDetails');

        Product::withSoldAndReturnSums($query);

        return Product::orderByNetSoldQuantity($query)
            ->orderBy('product_name');
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => self::topProductsAllTimeQuery())
            ->columns([
                TextColumn::make('product_name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('product_code')
                    ->label(__('Code'))
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('sold_quantity')
                    ->label(__('Sold quantity'))
                    ->state(fn (Product $record): float => $record->netSoldQuantity())
                    ->numeric(decimalPlaces: 0)
                    ->alignEnd()
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return Product::orderByNetSoldQuantity($query, $direction);
                    }),
            ])
            ->defaultSort('sold_quantity', 'desc')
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
