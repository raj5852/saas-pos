<?php

namespace App\Models;

use App\Enums\CustomerLedgerType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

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
