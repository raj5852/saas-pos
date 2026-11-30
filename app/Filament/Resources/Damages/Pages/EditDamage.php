<?php

namespace App\Filament\Resources\Damages\Pages;

use App\Filament\Resources\Damages\DamageResource;
use App\Models\Damage;
use App\Services\ProductDamageRecorder;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDamage extends EditRecord
{
    protected static string $resource = DamageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalDescription(__('Available stock for this product will be restored.'))
                ->using(
                    fn (Damage $record): bool => app(ProductDamageRecorder::class)->deleteRecord($record),
                ),
        ];
    }
}
