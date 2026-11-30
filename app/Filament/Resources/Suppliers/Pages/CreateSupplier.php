<?php

namespace App\Filament\Resources\Suppliers\Pages;

use App\Filament\Resources\Suppliers\SupplierResource;
use App\Models\Supplier;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateSupplier extends CreateRecord
{
    protected static string $resource = SupplierResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $raw = $this->form->getRawState();

        $data['wallet_balance'] = Supplier::walletBalance(
            (float) ($raw['opening_receivable'] ?? 0),
            (float) ($raw['opening_payable'] ?? 0),
        );

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            /** @var Supplier $supplier */
            $supplier = parent::handleRecordCreation($data);

            $supplier->recordOpeningLedger();

            return $supplier;
        });
    }
}
