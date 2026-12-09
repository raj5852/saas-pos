<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Account;
use App\Models\Order;
use App\Models\OrderDetail;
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
     * @param  array<int, array{order_detail_id: int, main_sub_qty: int}>  $lines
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
            $quantity = (int) ($line['main_sub_qty'] ?? 0);

            if ($quantity < 1) {
                continue;
            }

            $kept[] = [
                'order_detail_id' => (int) ($line['order_detail_id'] ?? 0),
                'main_sub_qty' => $quantity,
            ];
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
     * }>
     */
    #[Unexposed]
    public function returnLines(): array
    {
        $converter = app(StockInTextConverter::class);

        return $this->order->details
            ->map(function (OrderDetail $detail) use ($converter): ?array {
                $returned = (int) ReturnListProduct::query()
                    ->where('order_detail_id', $detail->id)
                    ->sum('main_sub_unit');
                $ordered = max(0, (int) $detail->main_sub_qty - $returned);

                if ($ordered < 1) {
                    return null;
                }

                $product = $detail->product;
                $hasSubUnit = filled($product?->sub_unit_name) && (int) $product?->related_by_value > 0;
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
                    'qtyMain' => intdiv($ordered, $factor),
                    'qtySub' => $ordered % $factor,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
