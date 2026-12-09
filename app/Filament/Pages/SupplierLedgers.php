<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Filament\Resources\Suppliers\Tables\SupplierLedgerTable;
use App\Models\SupplierLedger;
use BackedEnum;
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

class SupplierLedgers extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable {
        makeTable as makeBaseTable;
    }
    use TranslatesNavigation;

    protected static ?string $slug = 'supplier-ledger';

    protected static ?string $navigationLabel = 'Supplier ledger';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'People';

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
        return __('Supplier ledger');
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return SupplierLedgerTable::configure($table)
            ->emptyStateHeading(function (): string {
                if (blank($this->tableFilters['supplier']['value'] ?? null)) {
                    return __('Select a supplier first');
                }

                return __('No supplier ledgers');
            });
    }

    /**
     * @return Builder<SupplierLedger>
     */
    #[Unexposed]
    protected function getTableQuery(): Builder
    {
        $query = SupplierLedger::query()
            ->with(['supplier', 'ledgerable'])
            ->orderBy('date')
            ->orderBy('id');

        if (blank($this->tableFilters['supplier']['value'] ?? null)) {
            return $query->whereKey([]);
        }

        return $query;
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
