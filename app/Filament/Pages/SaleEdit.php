<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Account;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductImei;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class SaleEdit extends Page
{
    use HasPageShield;
    use TranslatesNavigation;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'sales/{order}/edit';

    protected string $view = 'filament.pages.sale-edit';

    public Order $order;

    public string $updateError = '';

    public function mount(Order $order): void
    {
        $this->order = $order->load(['customer', 'details.product']);
    }

    public function getTitle(): string|Htmlable
    {
        return __('Edit sale');
    }

    /**
     * @return list<array{
     *     id: int,
     *     label: string,
     *     name: string,
     *     price: string,
     *     mainUnitName: string,
     *     subUnitName: ?string,
     *     qtyMain: int,
     *     qtySub: int,
     *     factor: int,
     *     hasSubUnit: bool,
     *     hasImei: bool,
     *     tracksImeis: bool,
     *     imeis: list<string>,
     *     main_unit_name: string,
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
                $hasImei = (bool) $product->has_imei;
                $hasSubUnit = $hasImei ? false : $product->hasSubUnitStock();
                $factor = $hasSubUnit ? (int) $product->related_by_value : 1;
                $mainUnit = $product->main_unit_name ?: 'pc';
                $label = filled($product->product_code)
                    ? "{$product->product_name} · {$product->product_code}"
                    : $product->product_name;

                return [
                    'id' => $product->id,
                    'label' => $label,
                    'name' => $product->product_name,
                    'price' => number_format((float) $product->sale_price, 2, '.', ''),
                    'mainUnitName' => $mainUnit,
                    'main_unit_name' => $mainUnit,
                    'subUnitName' => $hasSubUnit ? $product->sub_unit_name : null,
                    'qtyMain' => $hasImei ? 0 : 1,
                    'qtySub' => 0,
                    'factor' => $factor,
                    'hasSubUnit' => $hasSubUnit,
                    'hasImei' => $hasImei,
                    'tracksImeis' => $hasImei,
                    'imeis' => [],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array{
     *     id: int,
     *     name: string,
     *     price: string,
     *     mainUnitName: string,
     *     subUnitName: ?string,
     *     qtyMain: int,
     *     qtySub: int,
     *     factor: int,
     *     hasSubUnit: bool,
     *     hasImei: bool,
     *     tracksImeis: bool,
     *     imeis: list<string>,
     *     main_unit_name: string,
     * }>
     */
    #[Unexposed]
    public function editLines(): array
    {
        $imeisByDetail = ProductImei::query()
            ->where('order_id', $this->order->id)
            ->orderBy('imei')
            ->get()
            ->groupBy('order_detail_id');

        return $this->order->details
            ->map(function (OrderDetail $detail) use ($imeisByDetail): array {
                $product = $detail->product;
                $imeis = $imeisByDetail->get($detail->id)?->pluck('imei')->values()->all() ?? [];
                $tracksImeis = (bool) $product?->has_imei && $imeis !== [];
                $hasSubUnit = ! $tracksImeis && ($product?->hasSubUnitStock() ?? false);
                $factor = $hasSubUnit ? (int) $product->related_by_value : 1;
                $quantity = $tracksImeis ? count($imeis) : (int) $detail->main_sub_qty;
                $mainUnit = $product?->main_unit_name ?: 'pc';

                return [
                    'id' => $detail->id,
                    'productId' => $detail->product_id,
                    'name' => $product?->product_name ?? 'Item',
                    'price' => number_format((float) $detail->price, 2, '.', ''),
                    'mainUnitName' => $mainUnit,
                    'main_unit_name' => $mainUnit,
                    'subUnitName' => $hasSubUnit ? $product->sub_unit_name : null,
                    'qtyMain' => $hasSubUnit ? intdiv($quantity, $factor) : $quantity,
                    'qtySub' => $hasSubUnit ? $quantity % $factor : 0,
                    'factor' => $factor,
                    'hasSubUnit' => $hasSubUnit,
                    'hasImei' => (bool) $product?->has_imei,
                    'tracksImeis' => $tracksImeis,
                    'imeis' => $imeis,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @return array{mode: string, amount: float, walkIn: bool, message: string}
     */
    public function reviewUpdate(array $lines): array
    {
        $this->updateError = '';

        try {
            $preview = $this->order->revisionPreview($lines);

            return [
                'mode' => $preview['mode'],
                'amount' => $preview['amount'],
                'walkIn' => $preview['walkIn'],
                'message' => '',
            ];
        } catch (InvalidArgumentException $exception) {
            $this->updateError = __($exception->getMessage());

            return [
                'mode' => 'error',
                'amount' => 0,
                'walkIn' => false,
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
            $this->order->revise(
                $lines,
                $payments,
                filled($refundAccountId) ? (int) $refundAccountId : null,
            );
        } catch (InvalidArgumentException $exception) {
            $this->updateError = __($exception->getMessage());

            return __($exception->getMessage());
        }

        $this->redirectRoute('sale-invoice.show', $this->order);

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
