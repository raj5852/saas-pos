<?php

namespace App\Models;

use App\Enums\CustomerLedgerType;
use App\Models\Concerns\BelongsToTenant;
use App\Services\StockInTextConverter;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

#[Fillable([
    'date',
    'customer_id',
    'invoice_no',
    'discount',
    'is_flat_discount',
    'discount_amount',
    'receivable',
    'paid',
    'product_returned',
    'due',
    'purchase_cost',
    'profit',
    'is_paid',
])]
class Order extends Model
{
    use BelongsToTenant;

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            if (blank($order->uuid)) {
                $order->uuid = get_uuid();
            }
        });
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return HasMany<OrderDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    public static function nextInvoiceNo(): int
    {
        return ((int) static::query()->max('invoice_no')) + 1;
    }

    /**
     * @param  array<int, array{
     *     product_id: int,
     *     main_sub_qty: int,
     *     qty_in_text: string,
     *     price: float,
     *     net_amount: float,
     * }>  $lines
     * @param  array<int, array{account_id: int, amount: float}>  $payments
     */
    public static function record(
        Customer $customer,
        string $date,
        array $lines,
        array $payments,
        float $walletPaid,
        ?float $discount,
        ?bool $isFlatDiscount,
        float $discountAmount,
        ?string $note,
    ): self {
        return DB::transaction(function () use ($customer, $date, $lines, $payments, $walletPaid, $discount, $isFlatDiscount, $discountAmount, $note): self {
            $customer = Customer::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();

            $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

            if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $date) {
                throw new InvalidArgumentException('Enter a valid sale date');
            }

            if ($note !== null && mb_strlen($note) > 1000) {
                throw new InvalidArgumentException('Note is too long');
            }

            if (! is_finite($walletPaid) || $walletPaid < 0 || $walletPaid > 9999999999.99) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            if (! is_finite($discountAmount) || $discountAmount < 0 || $discountAmount > 9999999999.99) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            if ($discount !== null && (! is_finite($discount) || $discount < 0 || $discount > 9999999999.99)) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            foreach ($lines as $line) {
                $quantity = (int) ($line['main_sub_qty'] ?? 0);
                $price = (float) ($line['price'] ?? -1);
                $net = (float) ($line['net_amount'] ?? -1);

                if ($quantity < 1 || $quantity > 999_999 || ! is_finite($price) || $price < 0 || $price > 9999999999.99 || ! is_finite($net) || $net < 0 || $net > 9999999999.99) {
                    throw new InvalidArgumentException('Enter a valid quantity');
                }
            }

            $seenAccounts = [];

            foreach ($payments as $payment) {
                $amount = (float) ($payment['amount'] ?? -1);
                $accountId = (int) ($payment['account_id'] ?? 0);

                if (! is_finite($amount) || $amount < 0 || $amount > 9999999999.99) {
                    throw new InvalidArgumentException('Enter a valid amount');
                }

                if ($amount <= 0) {
                    continue;
                }

                if (array_key_exists($accountId, $seenAccounts)) {
                    throw new InvalidArgumentException('Each account can be used once');
                }

                $seenAccounts[$accountId] = $amount;
            }

            if ($lines === []) {
                throw new InvalidArgumentException('Please select product first');
            }

            $gross = round(array_sum(array_map(
                fn (array $line): float => (float) $line['net_amount'],
                $lines,
            )), 2);
            $discountAmount = round($discountAmount, 2);

            if ($discountAmount > $gross) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            $receivable = round($gross - $discountAmount, 2);
            $cashPaid = round(array_sum($seenAccounts), 2);
            $walletPaid = round(max(0, $walletPaid), 2);
            $advance = round(max(0, -1 * (float) $customer->wallet_balance), 2);

            if ($walletPaid > $advance) {
                throw new InvalidArgumentException('Customer wallet payment cannot exceed the advance');
            }

            if (round($cashPaid + $walletPaid, 2) > $receivable) {
                throw new InvalidArgumentException('Pay amount cannot exceed the amount due');
            }

            $paid = round($cashPaid + $walletPaid, 2);
            $due = round($receivable - $paid, 2);

            if ($due > 0 && $customer->is_default) {
                throw new InvalidArgumentException('Walk-in customer does not support due.');
            }

            $purchaseCost = 0.0;
            $preparedLines = [];

            foreach ($lines as $line) {
                $product = Product::query()->findOrFail($line['product_id']);
                $allocation = $product->allocateSoldStock((int) $line['main_sub_qty']);
                $product->recordSoldStock((int) $line['main_sub_qty']);
                $purchaseCost += $allocation['cost'];
                $preparedLines[] = [
                    'product_id' => $line['product_id'],
                    'main_sub_qty' => (int) $line['main_sub_qty'],
                    'qty_in_text' => $line['qty_in_text'],
                    'price' => $line['price'],
                    'net_amount' => $line['net_amount'],
                    'purchase_detail_allocations' => $allocation['allocations'] === [] ? null : $allocation['allocations'],
                ];
            }

            $purchaseCost = round($purchaseCost, 2);

            $order = static::query()->create([
                'date' => $date,
                'customer_id' => $customer->id,
                'invoice_no' => static::nextInvoiceNo(),
                'discount' => $discount,
                'is_flat_discount' => $isFlatDiscount,
                'discount_amount' => $discountAmount,
                'receivable' => $receivable,
                'paid' => $paid,
                'product_returned' => 0,
                'due' => $due,
                'purchase_cost' => $purchaseCost,
                'profit' => round($receivable - $purchaseCost, 2),
                'is_paid' => $due === 0.0,
            ]);

            foreach ($preparedLines as $line) {
                OrderDetail::query()->create([
                    'order_id' => $order->id,
                    ...$line,
                ]);
            }

            if ($walletPaid > 0) {
                $customer->update([
                    'wallet_balance' => round((float) $customer->wallet_balance + $walletPaid, 2),
                ]);
            }

            $customer->ledgers()->create([
                'date' => $date,
                'type' => CustomerLedgerType::Sale,
                'debit' => 0,
                'credit' => $receivable,
                'note' => $note,
                'ledgerable_type' => $order->getMorphClass(),
                'ledgerable_id' => $order->id,
            ]);

            foreach ($seenAccounts as $accountId => $amount) {
                $account = Account::query()->findOrFail($accountId);
                $transition = $account->receiveOnSale($order, $amount, $note, $date);

                $customer->ledgers()->create([
                    'date' => $date,
                    'type' => CustomerLedgerType::Receipt,
                    'debit' => $amount,
                    'credit' => 0,
                    'note' => $note,
                    'ledgerable_type' => $transition->getMorphClass(),
                    'ledgerable_id' => $transition->id,
                ]);
            }

            $order->recordWalletUse($customer, $date, $walletPaid, $note);

            return $order;
        });
    }

    /**
     * @param  array<int, array{account_id: int, amount: float}>  $payments
     */
    public function payDue(array $payments, float $walletPaid, string $date, ?string $note): self
    {
        return DB::transaction(function () use ($payments, $walletPaid, $date, $note): self {
            $this->refreshForUpdate();

            $customer = $this->customer()->firstOrFail();
            $customer->refreshForUpdate();

            $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

            if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $date) {
                throw new InvalidArgumentException('Enter a valid payment date');
            }

            if ($note !== null && mb_strlen($note) > 1000) {
                throw new InvalidArgumentException('Note is too long');
            }

            if (! is_finite($walletPaid) || $walletPaid < 0 || $walletPaid > 9999999999.99) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            $seenAccounts = [];

            foreach ($payments as $payment) {
                $amount = (float) ($payment['amount'] ?? -1);
                $accountId = (int) ($payment['account_id'] ?? 0);

                if (! is_finite($amount) || $amount < 0 || $amount > 9999999999.99) {
                    throw new InvalidArgumentException('Enter a valid amount');
                }

                if ($amount <= 0) {
                    continue;
                }

                if (array_key_exists($accountId, $seenAccounts)) {
                    throw new InvalidArgumentException('Each account can be used once');
                }

                $seenAccounts[$accountId] = $amount;
            }

            $due = round((float) $this->due, 2);
            $cashPaid = round(array_sum($seenAccounts), 2);
            $walletPaid = round(max(0, $walletPaid), 2);
            $advance = round(max(0, -1 * (float) $customer->wallet_balance), 2);
            $paying = round($cashPaid + $walletPaid, 2);

            if ($due <= 0) {
                throw new InvalidArgumentException('This invoice has no due');
            }

            if ($paying <= 0) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            if ($walletPaid > $advance) {
                throw new InvalidArgumentException('Customer wallet payment cannot exceed the advance');
            }

            if ($paying > $due) {
                throw new InvalidArgumentException('Pay amount cannot exceed the amount due');
            }

            $remaining = round($due - $paying, 2);

            $this->update([
                'paid' => round((float) $this->paid + $paying, 2),
                'due' => $remaining,
                'is_paid' => $remaining === 0.0,
            ]);

            if ($walletPaid > 0) {
                $customer->update([
                    'wallet_balance' => round((float) $customer->wallet_balance + $walletPaid, 2),
                ]);
            }

            foreach ($seenAccounts as $accountId => $amount) {
                $account = Account::query()->findOrFail($accountId);
                $transition = $account->receiveOnSale($this, $amount, $note, $date);

                $customer->ledgers()->create([
                    'date' => $date,
                    'type' => CustomerLedgerType::Receipt,
                    'debit' => $amount,
                    'credit' => 0,
                    'note' => $note,
                    'ledgerable_type' => $transition->getMorphClass(),
                    'ledgerable_id' => $transition->id,
                ]);
            }

            $this->recordWalletUse($customer, $date, $walletPaid, $note);

            return $this;
        });
    }

    /**
     * @param  array<int, array{order_detail_id: int, main_sub_qty: int}>  $lines
     */
    public function recordReturn(array $lines, bool $refundCash, float $cashAmount, ?int $accountId): ReturnList
    {
        return DB::transaction(function () use ($lines, $refundCash, $cashAmount, $accountId): ReturnList {
            $this->refreshForUpdate();

            $customer = $this->customer()->firstOrFail();
            $customer->refreshForUpdate();

            if ($lines === []) {
                throw new InvalidArgumentException('Enter a valid quantity');
            }

            if (! is_finite($cashAmount) || $cashAmount < 0 || $cashAmount > 9999999999.99) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            $prepared = [];
            $claimed = [];
            $total = 0.0;

            foreach ($lines as $line) {
                $detailId = (int) ($line['order_detail_id'] ?? 0);
                $quantity = (int) ($line['main_sub_qty'] ?? 0);

                if ($quantity < 1 || $quantity > 999_999) {
                    throw new InvalidArgumentException('Enter a valid quantity');
                }

                $detail = $this->details()->whereKey($detailId)->lockForUpdate()->first();

                if ($detail === null) {
                    throw new InvalidArgumentException('Enter a valid quantity');
                }

                $claimed[$detail->id] = ($claimed[$detail->id] ?? 0) + $quantity;
                $alreadyReturned = (int) ReturnListProduct::query()
                    ->where('order_detail_id', $detail->id)
                    ->sum('main_sub_unit');

                if ($claimed[$detail->id] > (int) $detail->main_sub_qty - $alreadyReturned) {
                    throw new InvalidArgumentException('Return quantity exceeds the sold quantity.');
                }

                $amount = $this->chargedReturnAmount($detail, $quantity);
                $total += $amount;

                $prepared[$detail->id] = [
                    'detail' => $detail,
                    'quantity' => ($prepared[$detail->id]['quantity'] ?? 0) + $quantity,
                    'amount' => round(($prepared[$detail->id]['amount'] ?? 0) + $amount, 2),
                ];
            }

            $total = round($total, 2);
            $cash = $refundCash ? round($cashAmount, 2) : 0.0;
            $due = round((float) $this->due, 2);
            $refundable = round(max(0, $total - $due), 2);

            if ($cash > $refundable) {
                throw new InvalidArgumentException('Cash refund cannot exceed the paid amount.');
            }

            if ($customer->is_default && $refundable > 0 && $cash !== $refundable) {
                throw new InvalidArgumentException('Walk-in return must be paid back in cash.');
            }

            if ($cash > 0 && ($accountId === null || $accountId < 1 || ! Account::query()->whereKey($accountId)->exists())) {
                throw new InvalidArgumentException('Please select a transaction account');
            }

            $advance = round($refundable - $cash, 2);
            $date = now()->toDateString();

            $returnList = ReturnList::query()->create([
                'order_id' => $this->id,
                'customer_id' => $customer->id,
                'sale_date' => $this->date->toDateString(),
                'discount' => 0,
                'total' => $total,
                'cash_refunded' => $cash,
                'wallet_amount' => $advance,
            ]);

            $restoredCost = 0.0;
            $converter = app(StockInTextConverter::class);

            foreach ($prepared as $line) {
                /** @var OrderDetail $detail */
                $detail = $line['detail'];
                $product = $detail->product()->lockForUpdate()->firstOrFail();

                try {
                    $restoredCost += $product->restoreSoldBatches($detail, $line['quantity']);
                    $product->recordReturnedStock($line['quantity']);
                } catch (RuntimeException $exception) {
                    throw new InvalidArgumentException($exception->getMessage());
                }

                $returnList->products()->create([
                    'product_id' => $product->id,
                    'order_detail_id' => $detail->id,
                    'main_sub_unit' => $line['quantity'],
                    'total_in_text' => $converter->fromAvailableStock(
                        $line['quantity'],
                        (string) $product->main_unit_name,
                        $product->sub_unit_name,
                        $product->related_by_value !== null ? (int) $product->related_by_value : null,
                    ),
                    'amount' => $line['amount'],
                ]);
            }

            $productReturned = round((float) $this->product_returned + $total, 2);
            $dueLeft = round(max(0, $due - $total), 2);
            $purchaseCost = round(max(0, (float) $this->purchase_cost - $restoredCost), 2);

            $this->update([
                'product_returned' => $productReturned,
                'due' => $dueLeft,
                'is_paid' => $dueLeft === 0.0,
                'purchase_cost' => $purchaseCost,
                'profit' => round(((float) $this->receivable - $productReturned) - $purchaseCost, 2),
            ]);

            if ($advance > 0) {
                $customer->update([
                    'wallet_balance' => round((float) $customer->wallet_balance - $advance, 2),
                ]);
            }

            $customer->ledgers()->create([
                'date' => $date,
                'type' => CustomerLedgerType::Return,
                'debit' => $total,
                'credit' => 0,
                'ledgerable_type' => $returnList->getMorphClass(),
                'ledgerable_id' => $returnList->id,
            ]);

            if ($cash > 0) {
                $account = Account::query()->findOrFail($accountId);
                $transition = $account->refundOnReturn($returnList, $cash, $date);

                $customer->ledgers()->create([
                    'date' => $date,
                    'type' => CustomerLedgerType::Payment,
                    'debit' => 0,
                    'credit' => $cash,
                    'ledgerable_type' => $transition->getMorphClass(),
                    'ledgerable_id' => $transition->id,
                ]);
            }

            return $returnList;
        });
    }

    public function chargedShare(): float
    {
        $gross = round((float) $this->receivable + (float) $this->discount_amount, 2);

        if ($gross <= 0.0) {
            return 0.0;
        }

        return (float) $this->receivable / $gross;
    }

    public function chargedReturnAmount(OrderDetail $detail, int $quantity): float
    {
        $product = $detail->product;
        $hasSubUnit = filled($product?->sub_unit_name) && (int) $product?->related_by_value > 0;
        $shelf = $hasSubUnit
            ? (float) $detail->price * $quantity / max(1, (int) $product->related_by_value)
            : (float) $detail->price * $quantity;

        return round($shelf * $this->chargedShare(), 2);
    }

    private function recordWalletUse(Customer $customer, string $date, float $walletPaid, ?string $note): void
    {
        if ($walletPaid <= 0) {
            return;
        }

        $customer->ledgers()->create([
            'date' => $date,
            'type' => CustomerLedgerType::Wallet,
            'debit' => $walletPaid,
            'credit' => 0,
            'note' => $note,
            'ledgerable_type' => $this->getMorphClass(),
            'ledgerable_id' => $this->id,
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'discount' => 'decimal:2',
            'is_flat_discount' => 'boolean',
            'discount_amount' => 'decimal:2',
            'receivable' => 'decimal:2',
            'paid' => 'decimal:2',
            'product_returned' => 'decimal:2',
            'due' => 'decimal:2',
            'purchase_cost' => 'decimal:2',
            'profit' => 'decimal:2',
            'is_paid' => 'boolean',
        ];
    }
}
