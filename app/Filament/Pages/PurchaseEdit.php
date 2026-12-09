<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Account;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class PurchaseEdit extends Page
{
    use HasPageShield;
    use TranslatesNavigation;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'purchases/{purchase}/edit';

    protected string $view = 'filament.pages.purchase-edit';

    public Purchase $purchase;

    public string $updateError = '';

    public function mount(Purchase $purchase): void
    {
        $this->purchase = $purchase->load(['supplier', 'details.product']);

        if ($this->purchase->supplier?->is_default) {
            $this->updateError = 'Cannot update: the default supplier cannot be edited.';
        }
    }

    public function getTitle(): string|Htmlable
    {
        return __('Edit purchase');
    }

    /**
     * @return list<array{
     *     id: int,
     *     label: string,
     *     name: string,
     *     rate: string,
     *     mainUnitName: string,
     *     subUnitName: ?string,
     *     qtyMain: int,
     *     qtySub: int,
     *     factor: int,
     *     hasSubUnit: bool,
     * }>
     */
    public function searchProducts(string $search): array
    {
        $search = trim($search);

        if ($search === '') {
            return [];
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

        return Product::query()
            ->where(function (Builder $query) use ($escaped): void {
                $query
                    ->where('product_name', 'like', "%{$escaped}%")
                    ->orWhere('product_code', 'like', "%{$escaped}%");
            })
            ->orderBy('product_name')
            ->limit(8)
            ->get()
            ->map(function (Product $product): array {
                $hasSubUnit = $product->hasSubUnitStock();
                $factor = $hasSubUnit ? (int) $product->related_by_value : 1;
                $mainUnit = $product->main_unit_name ?: 'pc';
                $label = filled($product->product_code)
                    ? "{$product->product_name} · {$product->product_code}"
                    : $product->product_name;

                return [
                    'id' => $product->id,
                    'label' => $label,
                    'name' => $product->product_name,
                    'rate' => number_format((float) $product->purchase_cost, 2, '.', ''),
                    'mainUnitName' => $mainUnit,
                    'subUnitName' => $hasSubUnit ? $product->sub_unit_name : null,
                    'qtyMain' => 1,
                    'qtySub' => 0,
                    'factor' => $factor,
                    'hasSubUnit' => $hasSubUnit,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array{
     *     id: int,
     *     productId: int,
     *     name: string,
     *     rate: string,
     *     mainUnitName: string,
     *     subUnitName: ?string,
     *     qtyMain: int,
     *     qtySub: int,
     *     factor: int,
     *     hasSubUnit: bool,
     * }>
     */
    #[Unexposed]
    public function editLines(): array
    {
        return $this->purchase->details
            ->map(function (PurchaseDetail $detail): array {
                $product = $detail->product;
                $hasSubUnit = $product?->hasSubUnitStock() ?? false;
                $factor = $hasSubUnit ? (int) $product->related_by_value : 1;
                $quantity = (int) $detail->quantity_in_sub_units;

                return [
                    'id' => $detail->id,
                    'productId' => $detail->product_id,
                    'name' => $product?->product_name ?? 'Item',
                    'rate' => number_format((float) $detail->purchase_rate, 2, '.', ''),
                    'mainUnitName' => $product?->main_unit_name ?: 'pc',
                    'subUnitName' => $hasSubUnit ? $product->sub_unit_name : null,
                    'qtyMain' => $hasSubUnit ? intdiv($quantity, $factor) : $quantity,
                    'qtySub' => $hasSubUnit ? $quantity % $factor : 0,
                    'factor' => $factor,
                    'hasSubUnit' => $hasSubUnit,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @return array{mode: string, amount: float, message: string}
     */
    public function reviewUpdate(array $lines): array
    {
        $this->updateError = '';

        try {
            $preview = $this->purchase->revisionPreview($lines);

            return [
                'mode' => $preview['mode'],
                'amount' => $preview['amount'],
                'message' => '',
            ];
        } catch (InvalidArgumentException $exception) {
            $this->updateError = __($exception->getMessage());

            return [
                'mode' => 'error',
                'amount' => 0,
                'message' => __($exception->getMessage()),
            ];
        }
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @param  list<array<string, mixed>>  $payments
     */
    public function applyUpdate(array $lines, array $payments = [], mixed $refundAccountId = null): ?string
    {
        $this->updateError = '';

        try {
            $this->purchase->revise(
                $lines,
                $payments,
                filled($refundAccountId) ? (int) $refundAccountId : null,
            );
        } catch (InvalidArgumentException $exception) {
            $this->updateError = __($exception->getMessage());

            return __($exception->getMessage());
        }

        $this->redirect(ManagePurchases::getUrl());

        return null;
    }

    /**
     * @return array<int|string, string>
     */
    #[Unexposed]
    public function accountOptions(): array
    {
        return Account::selectableOptions();
    }
}
