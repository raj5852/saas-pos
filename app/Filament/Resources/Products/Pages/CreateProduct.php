<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Models\Unit;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected int $openingMainStock = 0;

    protected int $openingSubStock = 0;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $unit = Unit::query()->findOrFail($data['unit_id']);

        $data['main_unit_name'] = $unit->unit_name;
        $data['sub_unit_name'] = filled($data['sub_unit'] ?? null)
            ? Unit::unitName($data['sub_unit'])
            : null;
        $data['unit_operator'] = $unit->operator;
        $data['related_by_value'] = $unit->related_by_value;
        $data['sub_unit_sale_price'] = filled($data['sub_unit'] ?? null)
            ? Product::calculateSubUnitSalePrice((float) $data['sale_price'], $unit->related_by_value)
            : null;

        $this->openingMainStock = (int) ($data['first_opening_stock'] ?? 0);
        $this->openingSubStock = filled($data['sub_unit'] ?? null)
            ? (int) ($data['second_opening_stock'] ?? 0)
            : 0;

        unset(
            $data['first_opening_stock'],
            $data['second_opening_stock'],
            $data['_main_unit_name'],
            $data['_sub_unit_name'],
        );

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            /** @var Product $product */
            $product = parent::handleRecordCreation($data);

            $product->inventory()->create(
                $product->openingInventoryAttributes($this->openingMainStock, $this->openingSubStock)
            );

            $product->recordOpeningStockPurchase($this->openingMainStock, $this->openingSubStock);

            return $product;
        });
    }
}
