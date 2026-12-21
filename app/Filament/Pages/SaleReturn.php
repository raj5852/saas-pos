<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Account;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\ProductImei;
use App\Models\ReturnListProduct;
use App\Services\StockInTextConverter;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;

class SaleReturn extends Page
{
    use HasPageShield;
    use TranslatesNavigation;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'sales/{order}/return';

    protected string $view = 'filament.pages.sale-return';

    public Order $order;

    public string $returnError = '';

    public function mount(Order $order): void
    {
        $this->order = $order->load(['customer', 'details.product']);
    }

    public function getTitle(): string|Htmlable
    {
        return __('Return');
    }

    /**
     * @param  array<int, array{order_detail_id: int, main_sub_qty: int, imeis?: list<string>}>  $lines
     */
    public function submitReturn(array $lines, bool $refundCash, string $cashAmount, mixed $accountId): void
    {
        $this->returnError = '';
        $amount = $this->returnAmount($cashAmount);

        if ($amount === null) {
            $this->returnError = 'Enter a valid amount';

            return;
        }

        $kept = [];

        foreach ($lines as $line) {
            $imeis = [];

            if (is_array($line['imeis'] ?? null)) {
                foreach ($line['imeis'] as $imei) {
                    if (is_string($imei) || is_int($imei)) {
                        $imeis[] = (string) $imei;
                    }
                }
            }

            $quantity = $imeis !== [] ? count($imeis) : (int) ($line['main_sub_qty'] ?? 0);

            if ($quantity < 1) {
                continue;
            }

            $keptLine = [
                'order_detail_id' => (int) ($line['order_detail_id'] ?? 0),
                'main_sub_qty' => $quantity,
            ];

            if ($imeis !== []) {
                $keptLine['imeis'] = $imeis;
            }

            $kept[] = $keptLine;
        }

        if ($kept === []) {
            $this->returnError = 'Enter a valid quantity';

            return;
        }

        try {
            $this->order->recordReturn(
                lines: $kept,
                refundCash: $refundCash,
                cashAmount: $amount,
                accountId: filled($accountId) ? (int) $accountId : null,
            );
        } catch (InvalidArgumentException $exception) {
            $this->returnError = __($exception->getMessage());

            return;
        }

        $this->redirect(Sales::getUrl());
    }

    /**
     * @return array<int, string>
     */
    #[Unexposed]
    public function accountOptions(): array
    {
        return Account::selectableOptions();
    }

    private function returnAmount(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_string($value)) {
            $value = trim($value);
        }

        if (! is_int($value) && ! is_float($value) && ! is_numeric($value)) {
            return null;
        }

        $amount = round((float) $value, 2);

        if (! is_finite($amount) || $amount < 0 || $amount > 9999999999.99) {
            return null;
        }

        return $amount;
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     ordered: int,
     *     qtyText: string,
     *     unitPrice: float,
     *     hasSubUnit: bool,
     *     mainUnitName: string,
     *     subUnitName: ?string,
     *     factor: int,
     *     qtyMain: int,
     *     qtySub: int,
     *     hasImei: bool,
     *     soldImeis: list<string>,
     *     selectedImeis: list<string>,
     * }>
     */
    #[Unexposed]
    public function returnLines(): array
    {
        $converter = app(StockInTextConverter::class);
        $soldImeisByDetail = ProductImei::query()
            ->where('order_id', $this->order->id)
            ->where('is_sold', true)
            ->orderBy('imei')
            ->get()
            ->groupBy('order_detail_id');

        return $this->order->details
            ->map(function (OrderDetail $detail) use ($converter, $soldImeisByDetail): ?array {
                $returned = (int) ReturnListProduct::query()
                    ->where('order_detail_id', $detail->id)
                    ->sum('main_sub_unit');
                $ordered = max(0, (int) $detail->main_sub_qty - $returned);

                if ($ordered < 1) {
                    return null;
                }

                $product = $detail->product;
                $soldImeis = $soldImeisByDetail->get($detail->id)?->pluck('imei')->values()->all() ?? [];
                $hasImei = (bool) $product?->has_imei && $soldImeis !== [];
                $hasSubUnit = ! $hasImei && filled($product?->sub_unit_name) && (int) $product?->related_by_value > 0;
                $factor = $hasSubUnit ? (int) $product->related_by_value : 1;
                $qtyText = $returned === 0
                    ? $detail->qty_in_text
                    : $converter->fromAvailableStock(
                        $ordered,
                        $product?->main_unit_name ?: 'pc',
                        $hasSubUnit ? $product?->sub_unit_name : null,
                        $hasSubUnit ? $factor : null,
                    );

                return [
                    'id' => $detail->id,
                    'name' => $product?->product_name ?? 'Item',
                    'ordered' => $ordered,
                    'qtyText' => $qtyText,
                    'unitPrice' => round((float) $detail->price, 2),
                    'hasSubUnit' => $hasSubUnit,
                    'mainUnitName' => $product?->main_unit_name ?: 'pc',
                    'subUnitName' => $hasSubUnit ? $product->sub_unit_name : null,
                    'factor' => $factor,
                    'qtyMain' => $hasImei ? count($soldImeis) : intdiv($ordered, $factor),
                    'qtySub' => $hasImei ? 0 : $ordered % $factor,
                    'hasImei' => $hasImei,
                    'soldImeis' => $soldImeis,
                    'selectedImeis' => $soldImeis,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
