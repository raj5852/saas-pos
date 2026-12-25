<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected int $openingMainStock = 0;

    protected int $openingSubStock = 0;

    #[Unexposed]
    public function mount(): void
    {
        parent::mount();

        $this->refuseWhenLimitReached(redirect: true);
    }

    protected function beforeCreate(): void
    {
        $this->refuseWhenLimitReached();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! Setting::current()->has_imei) {
            $data['has_imei'] = false;
        }

        if (! empty($data['has_imei'])) {
            $defaultUnitId = Unit::defaultUnitId();

            if ($defaultUnitId === null) {
                Notification::make()
                    ->title(__('Default unit is missing'))
                    ->danger()
                    ->send();

                $this->halt();
            }

            $data['unit_id'] = $defaultUnitId;
            $data['sub_unit'] = null;
            $this->openingMainStock = 0;
            $this->openingSubStock = 0;
        }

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

        if (empty($data['has_imei'])) {
            $this->openingMainStock = (int) ($data['first_opening_stock'] ?? 0);
            $this->openingSubStock = filled($data['sub_unit'] ?? null)
                ? (int) ($data['second_opening_stock'] ?? 0)
                : 0;
        }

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
            $this->refuseWhenLimitReached();

            /** @var Product $product */
            $product = parent::handleRecordCreation($data);

            $product->inventory()->create(
                $product->openingInventoryAttributes($this->openingMainStock, $this->openingSubStock)
            );

            $product->recordOpeningStockPurchase($this->openingMainStock, $this->openingSubStock);

            return $product;
        });
    }

    private function refuseWhenLimitReached(bool $redirect = false): void
    {
        if (! Product::hasReachedLimit()) {
            return;
        }

        Notification::make()
            ->title(__('Cannot create: this shop already has 5,000 products.'))
            ->danger()
            ->send();

        if ($redirect) {
            $this->redirect(ProductResource::getUrl('index'));

            return;
        }

        $this->halt();
    }
}
