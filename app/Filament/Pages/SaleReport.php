<?php

namespace App\Filament\Pages;

use App\Enums\CustomerLedgerType;
use App\Enums\TransitionType;
use App\Filament\Concerns\TranslatesNavigation;
use App\Filament\Pages\Concerns\PaysSaleDue;
use App\Models\CustomerLedger;
use App\Models\Order;
use App\Models\ReturnListProduct;
use App\Models\Transition;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class SaleReport extends Page
{
    use HasPageShield;
    use PaysSaleDue;
    use TranslatesNavigation;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'sales/{order}/report';

    protected string $view = 'filament.pages.sale-report';

    public Order $order;

    public function mount(Order $order): void
    {
        $this->order = $order->load('customer');
    }

    public function getTitle(): string|Htmlable
    {
        return __('Sale report');
    }

    public function deletePayment(string $kind, int $id): void
    {
        try {
            $this->order->voidPayment($kind, $id);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title(__('You cannot delete this payment'))
                ->body(__($exception->getMessage()))
                ->danger()
                ->send();

            return;
        }

        $this->order->refresh()->load('customer');

        Notification::make()
            ->title(__('Payment deleted'))
            ->success()
            ->send();
    }

    public function openSalePayment(): void
    {
        $this->order->refresh()->load('customer');
        $this->openDuePayment($this->order);
    }

    protected function afterDuePaymentSaved(): void
    {
        $this->order->refresh()->load('customer');
    }

    /**
     * @return list<array{kind: string, id: int, date: string, amount: float}>
     */
    public function payments(): array
    {
        $cash = Transition::query()
            ->where('transitionable_type', $this->order->getMorphClass())
            ->where('transitionable_id', $this->order->id)
            ->where('type', TransitionType::Received)
            ->orderBy('date')
            ->orderBy('id')
            ->get()
            ->map(fn (Transition $transition): array => [
                'kind' => 'cash',
                'id' => $transition->id,
                'sort' => ($transition->date?->format('Y-m-d') ?? '').'-'.$transition->id,
                'date' => $transition->date?->format('M j, Y') ?? '',
                'amount' => round((float) $transition->amount, 2),
            ]);

        $wallet = $this->order->customer?->ledgers()
            ->where('type', CustomerLedgerType::Wallet)
            ->where('ledgerable_type', $this->order->getMorphClass())
            ->where('ledgerable_id', $this->order->id)
            ->where('debit', '>', 0)
            ->orderBy('date')
            ->orderBy('id')
            ->get()
            ->map(fn (CustomerLedger $ledger): array => [
                'kind' => 'wallet',
                'id' => $ledger->id,
                'sort' => ($ledger->date?->format('Y-m-d') ?? '').'-'.$ledger->id,
                'date' => $ledger->date?->format('M j, Y') ?? '',
                'amount' => round((float) $ledger->debit, 2),
            ]) ?? collect();

        return $cash
            ->concat($wallet)
            ->sortBy('sort')
            ->map(fn (array $payment): array => [
                'kind' => $payment['kind'],
                'id' => $payment['id'],
                'date' => $payment['date'],
                'amount' => $payment['amount'],
            ])
            ->values()
            ->all();
    }

    public function hasReturns(): bool
    {
        return $this->order->returns()->exists();
    }

    /**
     * @return list<array{product: string, quantity: string, unit_price: float, subtotal: float}>
     */
    public function returnLines(): array
    {
        return ReturnListProduct::query()
            ->whereHas('returnList', function (Builder $query): void {
                $query->where('order_id', $this->order->id);
            })
            ->with(['product', 'returnList'])
            ->get()
            ->sortBy(fn (ReturnListProduct $line): string => sprintf('%010d-%010d', $line->return_list_id, $line->id))
            ->map(fn (ReturnListProduct $line): array => [
                'product' => $line->product?->product_name ?? 'Item',
                'quantity' => (string) $line->total_in_text,
                'unit_price' => $this->returnUnitPrice($line),
                'subtotal' => round((float) $line->amount, 2),
            ])
            ->values()
            ->all();
    }

    private function returnUnitPrice(ReturnListProduct $line): float
    {
        $quantity = (int) $line->main_sub_unit;
        $product = $line->product;
        $factor = (int) ($product?->related_by_value ?? 0);
        $mainQuantity = filled($product?->sub_unit_name) && $factor > 0
            ? $quantity / $factor
            : $quantity;

        if ($mainQuantity <= 0) {
            return 0.0;
        }

        return round((float) $line->amount / $mainQuantity, 2);
    }
}
