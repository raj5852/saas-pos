<?php

namespace App\Filament\Resources\Accounts\Pages;

use App\Filament\Resources\Accounts\AccountResource;
use App\Filament\Resources\Accounts\Tables\AccountTransitionHistoryTable;
use App\Models\Transition;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

class AccountHistory extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable {
        makeTable as makeBaseTable;
    }

    protected static string $resource = AccountResource::class;

    protected static bool $shouldRegisterNavigation = false;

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

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string|Htmlable
    {
        return __('Account history');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->getRecord()->name;
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return AccountTransitionHistoryTable::configure($table);
    }

    #[Unexposed]
    protected function getTableQuery(): Builder
    {
        return Transition::query()
            ->where('account_id', $this->getRecord()->getKey())
            ->latest('date')
            ->latest('id');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                EmbeddedTable::make(),
            ]);
    }
}
