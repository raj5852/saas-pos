<?php

namespace App\Models;

use App\Enums\CustomerLedgerType;
use App\Enums\TransitionType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

#[Fillable([
    'order_id',
    'customer_id',
    'sale_date',
    'discount',
    'total',
    'cash_refunded',
    'wallet_amount',
])]
class ReturnList extends Model
{
    use BelongsToTenant;

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return HasMany<ReturnListProduct, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(ReturnListProduct::class);
    }

    /**
     * @return list<string>
     */
    public function returnedImeis(): array
    {
        return $this->products
            ->flatMap(fn (ReturnListProduct $line): array => is_array($line->imeis) ? $line->imeis : [])
            ->filter(fn (mixed $imei): bool => is_string($imei) && $imei !== '')
            ->unique()
            ->values()
            ->all();
    }

    public function canVoid(): bool
    {
        return $this->cannotVoidReason() === null;
    }

    public function cannotVoidReason(): ?string
    {
        $hasLaterReturn = static::query()
            ->where('order_id', $this->order_id)
            ->where('id', '>', $this->id)
            ->exists();

        if ($hasLaterReturn) {
            return 'Cannot delete: a later return exists for this sale.';
        }

        $this->loadMissing(['products.product']);

        foreach ($this->products as $line) {
            $product = $line->product ?? Product::query()->find($line->product_id);
            $slices = $line->purchase_detail_allocations;

            if ($slices === null && $product !== null && PurchaseDetail::query()->where('product_id', $product->id)->exists()) {
                return 'Cannot delete: this return has no saved batch slices.';
            }

            foreach ($slices ?? [] as $slice) {
                $take = (int) ($slice['quantity'] ?? 0);

                if ($take < 1) {
                    continue;
                }

                $available = (int) PurchaseDetail::query()
                    ->whereKey($slice['purchase_detail_id'])
                    ->value('available_main_sub_qty');

                if ($take > $available) {
                    return 'Cannot delete: returned stock has been sold.';
                }
            }

            $inventoryAvailable = (int) $product?->inventory()->value('available_stock');

            if ((int) $line->main_sub_unit > $inventoryAvailable) {
                return 'Cannot delete: returned stock has been sold.';
            }

            $imeis = $line->imeis ?? [];

            if ($imeis !== []) {
                $unsold = ProductImei::query()
                    ->whereIn('imei', $imeis)
                    ->where('is_sold', false)
                    ->count();

                if ($unsold !== count($imeis)) {
                    return 'Cannot delete: returned stock has been sold.';
                }
            }
        }

        return null;
    }

    public function void(): void
    {
        DB::transaction(function (): void {
            $this->refreshForUpdate();

            $reason = $this->cannotVoidReason();

            if ($reason !== null) {
                throw new InvalidArgumentException($reason);
            }

            $order = $this->order()->lockForUpdate()->firstOrFail();
            $customer = $this->customer()->lockForUpdate()->firstOrFail();
            $this->loadMissing(['products.product']);

            $restoredCost = 0.0;

            foreach ($this->products as $line) {
                $product = $line->product()->lockForUpdate()->firstOrFail();
                $detail = $line->orderDetail()->lockForUpdate()->firstOrFail();
                $slices = $line->purchase_detail_allocations ?? [];

                try {
                    $lineCost = $slices === []
                        ? $product->inventoryValueFromMainUnitPrice((float) $product->purchase_cost, (int) $line->main_sub_unit)
                        : $product->undoReturnedBatches($detail, $slices);
                    $product->undoReturnedStock((int) $line->main_sub_unit);
                    $restoredCost += $lineCost;
                } catch (RuntimeException $exception) {
                    throw new InvalidArgumentException($exception->getMessage());
                }

                $imeis = $line->imeis ?? [];

                if ($imeis !== []) {
                    ProductImei::query()
                        ->whereIn('imei', $imeis)
                        ->lockForUpdate()
                        ->get();

                    ProductImei::query()
                        ->whereIn('imei', $imeis)
                        ->where('is_sold', false)
                        ->update([
                            'is_sold' => true,
                            'order_id' => $order->id,
                            'order_detail_id' => $detail->id,
                        ]);
                }
            }

            $total = round((float) $this->total, 2);
            $cashRefunded = round((float) $this->cash_refunded, 2);
            $walletAmount = round((float) $this->wallet_amount, 2);
            $dueBack = round(max(0, $total - $walletAmount), 2);
            $productReturned = round(max(0, (float) $order->product_returned - $total), 2);
            $paid = round(max(0, (float) $order->paid - $cashRefunded), 2);
            $due = round((float) $order->due + $dueBack, 2);
            $purchaseCost = round((float) $order->purchase_cost + $restoredCost, 2);

            $order->update([
                'paid' => $paid,
                'product_returned' => $productReturned,
                'due' => $due,
                'is_paid' => $due === 0.0,
                'purchase_cost' => $purchaseCost,
                'profit' => round(((float) $order->receivable - $productReturned) - $purchaseCost, 2),
            ]);

            $voidDate = now()->toDateString();
            $note = 'Return voided — Sale #'.$order->invoice_no;

            $customer->ledgers()->create([
                'date' => $voidDate,
                'type' => CustomerLedgerType::Return,
                'debit' => 0,
                'credit' => $total,
                'note' => $note,
                'ledgerable_type' => $this->getMorphClass(),
                'ledgerable_id' => $this->id,
            ]);

            if ($walletAmount > 0) {
                $customer->update([
                    'wallet_balance' => round((float) $customer->wallet_balance + $walletAmount, 2),
                ]);
            }

            Transition::query()
                ->where('transitionable_type', $this->getMorphClass())
                ->where('transitionable_id', $this->id)
                ->where('type', TransitionType::Spent)
                ->update([
                    'transitionable_type' => $order->getMorphClass(),
                    'transitionable_id' => $order->id,
                ]);

            $this->delete();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'cash_refunded' => 'decimal:2',
            'wallet_amount' => 'decimal:2',
        ];
    }
}
