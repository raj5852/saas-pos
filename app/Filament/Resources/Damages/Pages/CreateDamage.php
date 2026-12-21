<?php

namespace App\Filament\Resources\Damages\Pages;

use App\Filament\Resources\Damages\DamageResource;
use App\Models\Product;
use App\Services\ProductDamageRecorder;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CreateDamage extends CreateRecord
{
    protected static string $resource = DamageResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        /** @var Product $product */
        $product = Product::query()->with('inventory')->findOrFail($data['product_id']);

        $recorder = app(ProductDamageRecorder::class);
        $imeis = [];

        if ($product->has_imei) {
            $imeis = array_values(array_filter(
                is_array($data['imeis'] ?? null) ? $data['imeis'] : [],
                fn (mixed $imei): bool => is_string($imei) || is_int($imei),
            ));
            $imeis = array_map(fn (mixed $imei): string => (string) $imei, $imeis);
            $data['imeis'] = $imeis;
            $data['main_unit_qty'] = count($imeis);
            $data['sub_unit_qty'] = null;
        }

        $mainUnitQty = max(0, (int) ($data['main_unit_qty'] ?? 0));
        $subUnitQty = $product->hasSubUnitStock()
            ? max(0, (int) ($data['sub_unit_qty'] ?? 0))
            : 0;

        $totalInSubUnits = $product->has_imei
            ? count($imeis)
            : $recorder->quantityFromUnits($product, $mainUnitQty, $subUnitQty);

        if ($totalInSubUnits <= 0) {
            $message = __('Enter a damage quantity greater than zero.');

            Notification::make()
                ->title($message)
                ->danger()
                ->send();

            throw ValidationException::withMessages([
                'data.main_unit_qty' => $message,
            ]);
        }

        $availableStock = (int) ($product->inventory?->available_stock ?? 0);

        if ($totalInSubUnits > $availableStock) {
            $availableLabel = $product->inventory?->available_stock_in_text
                ?? (string) $availableStock;
            $message = __('Damage quantity cannot exceed available stock (:stock).', [
                'stock' => $availableLabel,
            ]);

            Notification::make()
                ->title($message)
                ->danger()
                ->send();

            $fields = [
                'data.main_unit_qty' => $message,
            ];

            if ($product->hasSubUnitStock()) {
                $fields['data.sub_unit_qty'] = $message;
            }

            throw ValidationException::withMessages($fields);
        }

        $data['main_unit_qty'] = $mainUnitQty;
        $data['sub_unit_qty'] = $product->hasSubUnitStock() ? $subUnitQty : null;
        $data['main_sub_qty'] = $totalInSubUnits;
        $data['main_sub_qty_in_text'] = $recorder->quantityInText($product, $mainUnitQty, $subUnitQty);

        unset(
            $data['_main_unit_name'],
            $data['_sub_unit_name'],
            $data['_available_stock_in_text'],
            $data['_has_imei'],
        );

        if (! $product->has_imei) {
            unset($data['imeis']);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $product = Product::query()->findOrFail($data['product_id']);

        try {
            return app(ProductDamageRecorder::class)->record($product, $data);
        } catch (RuntimeException $exception) {
            $message = $exception->getMessage() === 'Damage quantity exceeds available stock.'
                ? __('Damage quantity cannot exceed available stock.')
                : __($exception->getMessage());

            Notification::make()
                ->title($message)
                ->danger()
                ->send();

            throw ValidationException::withMessages([
                'data.main_unit_qty' => $message,
                'data.imeis' => $message,
            ]);
        }
    }
}
