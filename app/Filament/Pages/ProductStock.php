<?php

namespace App\Filament\Pages;

use App\Filament\Actions\CurrentPageFilamentExportHeaderAction;
use App\Filament\Concerns\TranslatesNavigation;
use App\Filament\Resources\Products\Tables\ProductStockTable;
use App\Models\Product;
use App\Models\ProductInventory;
use BackedEnum;
use Barryvdh\DomPDF\PDF;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use UnitEnum;

class ProductStock extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable {
        makeTable as makeBaseTable;
    }
    use TranslatesNavigation;

    protected static ?string $slug = 'stock';

    protected static ?string $navigationLabel = 'Stock';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Sale & Purchase';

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
        return __('Stock');
    }

    /**
     * @return array{product_count: int, sale_value: float, purchase_value: float}
     */
    public static function summaryFigures(): array
    {
        return [
            'product_count' => Product::query()->count(),
            'sale_value' => round((float) ProductInventory::query()->sum('sale_value'), 2),
            'purchase_value' => round((float) ProductInventory::query()->sum('purchase_value'), 2),
        ];
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return ProductStockTable::configure($table)
            ->headerActions([
                CurrentPageFilamentExportHeaderAction::make('export')
                    ->label(__('Export PDF'))
                    ->fileName('stock')
                    ->disableAdditionalColumns()
                    ->defaultFormat('pdf')
                    ->defaultPageOrientation('landscape')
                    ->modifyPdfWriter(fn (PDF $writer): PDF => $writer->setPaper('a4', 'landscape'))
                    ->disableTableColumns()
                    ->withColumns(ProductStockTable::exportColumns()),
            ]);
    }

    /**
     * @return Builder<Product>
     */
    #[Unexposed]
    public function getTableQuery(): Builder
    {
        return Product::query()
            ->with(['category', 'brand', 'inventory']);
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
