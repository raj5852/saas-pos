<?php

namespace App\Filament\Actions;

use AlperenErsoy\FilamentExport\Actions\FilamentExportHeaderAction;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CurrentPageFilamentExportHeaderAction extends FilamentExportHeaderAction
{
    public function getTableQuery(): Builder
    {
        $query = parent::getTableQuery();

        return $query->whereIn(
            $query->getModel()->getQualifiedKeyName(),
            $this->currentPageRecordKeys(),
        );
    }

    /**
     * @return list<int|string>
     */
    private function currentPageRecordKeys(): array
    {
        $livewire = $this->getLivewire();

        if (! $livewire instanceof HasTable) {
            return [];
        }

        $records = $livewire->getTableRecords();

        $items = match (true) {
            $records instanceof Paginator, $records instanceof CursorPaginator => $records->items(),
            default => $records->all(),
        };

        $keys = [];

        foreach ($items as $record) {
            if ($record instanceof Model) {
                $keys[] = $record->getKey();
            }
        }

        return $keys;
    }
}
