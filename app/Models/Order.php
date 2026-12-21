<?php

namespace App\Models;

use App\Enums\CustomerLedgerType;
use App\Enums\TransitionType;
use App\Models\Concerns\BelongsToTenant;
use App\Services\StockInTextConverter;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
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

    public const MAX_SALE_LINES = 50;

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

    /**
     * @return HasMany<ProductImei, $this>
     */
    public function imeis(): HasMany
    {
        return $this->hasMany(ProductImei::class)->orderBy('imei');
    }

    /**
     * @return HasMany<ReturnList, $this>
     */
    public function returns(): HasMany
    {
        return $this->hasMany(ReturnList::class);
    }

    public static function nextInvoiceNo(): int
    {
        return Setting::allocateInvoiceNo();
    }

    /**
     * @param  array<int, array{
     *     product_id: int,
     *     main_sub_qty: int,
     *     qty_in_text: string,
     *     price: float,
     *     net_amount: float,
     *     imeis?: list<string>,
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

                if ($quantity < 1 || $quantity > 999_999) {
                    throw new InvalidArgumentException('Enter a valid quantity');
                }

                if (! is_finite($price) || $price < 0 || $price > 9999999999.99 || ! is_finite($net) || $net < 0 || $net > 9999999999.99) {
                    throw new InvalidArgumentException('Enter a valid amount');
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

            if (count($lines) > self::MAX_SALE_LINES) {
                throw new InvalidArgumentException('A sale can include at most 50 products.');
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

            $products = static::productsForSaleLines($lines);
            $imeisByLine = static::saleImeisByLine($lines, $products);
            $purchaseCost = 0.0;
            $preparedLines = [];

            foreach ($lines as $index => $line) {
                $product = $products->get((int) $line['product_id'])
                    ?? Product::query()->findOrFail($line['product_id']);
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
                    'imeis' => $imeisByLine[$index] ?? [],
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
                $imeis = $line['imeis'];
                unset($line['imeis']);

                $detail = OrderDetail::query()->create([
                    'order_id' => $order->id,
                    ...$line,
                ]);

                static::sellLineImeis($order, $detail, $imeis);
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
                $account = Account::requireEnabled((int) $accountId, 'Please select a transaction account');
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
                $account = Account::requireEnabled((int) $accountId, 'Please select a transaction account');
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
     * @param  array<int, array{order_detail_id: int, main_sub_qty: int, imeis?: list<string>}>  $lines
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

                $imeis = $this->returnImeisForDetail($detail, $line['imeis'] ?? null, $quantity);
                $amount = $this->chargedReturnAmount($detail, $quantity);
                $total += $amount;

                $prepared[$detail->id] = [
                    'detail' => $detail,
                    'quantity' => ($prepared[$detail->id]['quantity'] ?? 0) + $quantity,
                    'amount' => round(($prepared[$detail->id]['amount'] ?? 0) + $amount, 2),
                    'imeis' => array_values(array_unique([
                        ...($prepared[$detail->id]['imeis'] ?? []),
                        ...$imeis,
                    ])),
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

            if ($cash > 0 && ($accountId === null || $accountId < 1 || ! Account::query()->enabled()->whereKey($accountId)->exists())) {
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
                    $restored = $product->restoreSoldBatches($detail, $line['quantity']);
                    $restoredCost += $restored['cost'];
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
                    'purchase_detail_allocations' => $restored['allocations'],
                    'imeis' => $line['imeis'] === [] ? null : $line['imeis'],
                ]);

                $this->unsellImeis($line['imeis']);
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
                $account = Account::requireEnabled((int) $accountId, 'Please select a transaction account');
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

    /**
     * @param  list<array{
     *     order_detail_id?: int|string|null,
     *     product_id?: int|string|null,
     *     qty_main?: int|string|null,
     *     qty_sub?: int|string|null,
     *     price?: float|string|null,
     * }>  $lines
     * @return array{mode: string, amount: float, walkIn: bool}
     */
    public function revisionPreview(array $lines): array
    {
        if ($this->returns()->exists()) {
            throw new InvalidArgumentException('Cannot update: this sale has a return.');
        }

        $breakdown = $this->revisionBreakdown($lines);

        return [
            'mode' => $breakdown['mode'],
            'amount' => $breakdown['amount'],
            'walkIn' => $breakdown['walk_in'],
        ];
    }

    /**
     * @param  list<array{
     *     order_detail_id?: int|string|null,
     *     product_id?: int|string|null,
     *     qty_main?: int|string|null,
     *     qty_sub?: int|string|null,
     *     price?: float|string|null,
     * }>  $lines
     * @param  list<array{account_id?: int|string|null, amount?: float|string|null}>  $payments
     */
    public function revise(array $lines, array $payments = [], ?int $refundAccountId = null): self
    {
        return DB::transaction(function () use ($lines, $payments, $refundAccountId): self {
            $this->refreshForUpdate();

            if ($this->returns()->exists()) {
                throw new InvalidArgumentException('Cannot update: this sale has a return.');
            }

            $customer = $this->customer()->lockForUpdate()->firstOrFail();
            $breakdown = $this->revisionBreakdown($lines);
            $cashIn = round(array_sum($this->revisionPayments($payments)), 2);

            if ($cashIn > $breakdown['collectible']) {
                throw new InvalidArgumentException('Pay amount cannot exceed the amount due');
            }

            if ($breakdown['walk_in'] && round($breakdown['collectible'] - $cashIn, 2) > 0) {
                throw new InvalidArgumentException('Walk-in customer does not support due.');
            }

            if ($breakdown['refund_cash'] > 0 && $refundAccountId === null) {
                throw new InvalidArgumentException('Select an account');
            }

            $purchaseCost = $this->applyRevisionLines($breakdown['lines']);
            $paid = round((float) $this->paid + $cashIn - $breakdown['refund_cash'] - $breakdown['wallet_restore'], 2);
            $receivable = $breakdown['receivable'];
            $due = round($receivable - $paid, 2);
            $today = now()->toDateString();
            $note = 'Sale updated — Sale #'.$this->invoice_no;
            $oldReceivable = round((float) $this->receivable, 2);

            $this->update([
                'receivable' => $receivable,
                'paid' => $paid,
                'due' => $due,
                'is_paid' => $due === 0.0,
                'purchase_cost' => $purchaseCost,
                'profit' => round($receivable - $purchaseCost, 2),
            ]);

            $difference = round($receivable - $oldReceivable, 2);

            if ($difference > 0) {
                $customer->ledgers()->create([
                    'date' => $today,
                    'type' => CustomerLedgerType::Sale,
                    'debit' => 0,
                    'credit' => $difference,
                    'note' => $note,
                    'ledgerable_type' => $this->getMorphClass(),
                    'ledgerable_id' => $this->id,
                ]);
            } elseif ($difference < 0) {
                $customer->ledgers()->create([
                    'date' => $today,
                    'type' => CustomerLedgerType::Sale,
                    'debit' => round(abs($difference), 2),
                    'credit' => 0,
                    'note' => $note,
                    'ledgerable_type' => $this->getMorphClass(),
                    'ledgerable_id' => $this->id,
                ]);
            }

            foreach ($this->revisionPayments($payments) as $accountId => $amount) {
                $account = Account::requireEnabled((int) $accountId, 'Select an account');

                $transition = $account->receiveOnSale($this, $amount, $note, $today);

                $customer->ledgers()->create([
                    'date' => $today,
                    'type' => CustomerLedgerType::Receipt,
                    'debit' => $amount,
                    'credit' => 0,
                    'note' => $note,
                    'ledgerable_type' => $transition->getMorphClass(),
                    'ledgerable_id' => $transition->id,
                ]);
            }

            if ($breakdown['refund_cash'] > 0) {
                $account = Account::requireEnabled((int) $refundAccountId, 'Select an account');

                $transition = $account->spendOnSale($this, $breakdown['refund_cash'], $note, $today);

                $customer->ledgers()->create([
                    'date' => $today,
                    'type' => CustomerLedgerType::Payment,
                    'debit' => 0,
                    'credit' => $breakdown['refund_cash'],
                    'note' => $note,
                    'ledgerable_type' => $transition->getMorphClass(),
                    'ledgerable_id' => $transition->id,
                ]);
            }

            if ($breakdown['wallet_restore'] > 0) {
                $customer->update([
                    'wallet_balance' => round((float) $customer->wallet_balance - $breakdown['wallet_restore'], 2),
                ]);

                $customer->ledgers()->create([
                    'date' => $today,
                    'type' => CustomerLedgerType::Wallet,
                    'debit' => 0,
                    'credit' => 0,
                    'note' => $note.' — wallet '.money($breakdown['wallet_restore']).' restored',
                    'ledgerable_type' => $this->getMorphClass(),
                    'ledgerable_id' => $this->id,
                ]);
            }

            return $this;
        });
    }

    /**
     * @param  list<array{
     *     order_detail_id?: int|string|null,
     *     product_id?: int|string|null,
     *     qty_main?: int|string|null,
     *     qty_sub?: int|string|null,
     *     price?: float|string|null,
     *     imeis?: list<string>,
     * }>  $lines
     * @return array{
     *     lines: list<array{order_detail_id: ?int, product_id: int, quantity: int, price: float, net: float, qty_in_text: string, imeis: list<string>}>,
     *     receivable: float,
     *     collectible: float,
     *     refund_cash: float,
     *     wallet_restore: float,
     *     mode: string,
     *     amount: float,
     *     walk_in: bool,
     * }
     */
    private function revisionBreakdown(array $lines): array
    {
        $prepared = $this->preparedRevisionLines($lines);
        $gross = round(array_sum(array_map(
            fn (array $line): float => $line['net'],
            $prepared,
        )), 2);
        $discount = round((float) $this->discount_amount, 2);

        if ($discount > $gross) {
            throw new InvalidArgumentException('Enter a valid amount');
        }

        $receivable = round($gross - $discount, 2);
        $oldReceivable = round((float) $this->receivable, 2);
        $paid = round((float) $this->paid, 2);
        $increase = round(max(0, $receivable - $oldReceivable), 2);
        $collectible = round(min($increase, max(0, $receivable - $paid)), 2);
        $overpayment = round(max(0, $paid - $receivable), 2);
        $netCash = $this->collectedCash();
        $walletApplied = round(max(0, $paid - $netCash), 2);
        $walletRestore = round(min($overpayment, $walletApplied), 2);
        $refundCash = round(min($overpayment - $walletRestore, max(0, $netCash)), 2);
        $mode = 'save';
        $amount = 0.0;

        if ($collectible > 0) {
            $mode = 'receive';
            $amount = $collectible;
        } elseif ($refundCash > 0) {
            $mode = 'refund';
            $amount = $refundCash;
        }

        return [
            'lines' => $prepared,
            'receivable' => $receivable,
            'collectible' => $collectible,
            'refund_cash' => $refundCash,
            'wallet_restore' => $walletRestore,
            'mode' => $mode,
            'amount' => $amount,
            'walk_in' => (bool) $this->customer?->is_default,
        ];
    }

    /**
     * @param  list<array{
     *     order_detail_id?: int|string|null,
     *     product_id?: int|string|null,
     *     qty_main?: int|string|null,
     *     qty_sub?: int|string|null,
     *     price?: float|string|null,
     *     imeis?: list<string>,
     * }>  $lines
     * @return list<array{order_detail_id: ?int, product_id: int, quantity: int, price: float, net: float, qty_in_text: string, imeis: list<string>}>
     */
    private function preparedRevisionLines(array $lines): array
    {
        if ($lines === []) {
            throw new InvalidArgumentException('Please select product first');
        }

        if (count($lines) > self::MAX_SALE_LINES) {
            throw new InvalidArgumentException('A sale can include at most 50 products.');
        }

        $prepared = [];
        $seenDetails = [];
        $converter = app(StockInTextConverter::class);

        foreach ($lines as $line) {
            $detailId = $line['order_detail_id'] ?? null;
            $detailId = is_numeric($detailId) && (int) $detailId > 0 ? (int) $detailId : null;
            $productId = (int) ($line['product_id'] ?? 0);
            $detail = null;

            if ($detailId !== null) {
                if (array_key_exists($detailId, $seenDetails)) {
                    throw new InvalidArgumentException('Enter a valid quantity');
                }

                $detail = $this->details->firstWhere('id', $detailId) ?? $this->details()->whereKey($detailId)->first();

                if ($detail === null) {
                    throw new InvalidArgumentException('Enter a valid quantity');
                }

                $seenDetails[$detailId] = true;
                $productId = (int) $detail->product_id;
            }

            $product = Product::query()->find($productId);

            if ($product === null) {
                throw new InvalidArgumentException('Please select product first');
            }

            $imeis = [];
            $hasSubUnit = $product->has_imei ? false : $product->hasSubUnitStock();
            $factor = $hasSubUnit ? (int) $product->related_by_value : 1;
            $qtyMain = max(0, (int) ($line['qty_main'] ?? 0));
            $qtySub = $hasSubUnit ? max(0, (int) ($line['qty_sub'] ?? 0)) : 0;
            $quantity = $hasSubUnit ? ($qtyMain * $factor) + $qtySub : $qtyMain;

            if ($product->has_imei) {
                $tracksImeis = $detail === null
                    || ProductImei::query()->where('order_detail_id', $detail->id)->exists()
                    || (is_array($line['imeis'] ?? null) && $line['imeis'] !== []);

                if ($tracksImeis) {
                    $imeis = $this->revisionImeisForLine($product, $detail, $line['imeis'] ?? null);
                    $quantity = count($imeis);
                }
            }
            $price = $line['price'] ?? null;

            if (is_string($price)) {
                $price = trim($price);
            }

            if ($quantity < 1 || $quantity > 999_999 || ! is_numeric($price)) {
                throw new InvalidArgumentException($quantity < 1 || $quantity > 999_999 ? 'Enter a valid quantity' : 'Enter a valid amount');
            }

            $price = round((float) $price, 2);

            if (! is_finite($price) || $price < 0 || $price > 9999999999.99) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            $net = $hasSubUnit
                ? round(($price * $quantity) / $factor, 2)
                : round($price * $quantity, 2);

            if ($net < 0 || $net > 9999999999.99) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            $mainUnit = $product->main_unit_name ?: 'pc';
            $qtyInText = $hasSubUnit
                ? $converter->fromSubUnitTotal($quantity, $factor, $mainUnit, (string) $product->sub_unit_name)
                : $converter->fromMainUnitOnly($quantity, $mainUnit);

            $prepared[] = [
                'order_detail_id' => $detailId,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'price' => $price,
                'net' => $net,
                'qty_in_text' => $qtyInText,
                'imeis' => $imeis,
            ];
        }

        $seenImeis = [];

        foreach ($prepared as $line) {
            foreach ($line['imeis'] as $imei) {
                if (isset($seenImeis[$imei])) {
                    throw new InvalidArgumentException('This IMEI is already added');
                }

                $seenImeis[$imei] = true;
            }
        }

        return $prepared;
    }

    /**
     * @param  list<array{order_detail_id: ?int, product_id: int, quantity: int, price: float, net: float, qty_in_text: string, imeis: list<string>}>  $lines
     */
    private function applyRevisionLines(array $lines): float
    {
        $details = $this->details()->lockForUpdate()->get()->keyBy('id');
        $kept = [];
        $costDelta = 0.0;

        $applyStock = function (Product $product, callable $callback) use (&$costDelta): void {
            try {
                $callback($product);
            } catch (RuntimeException $exception) {
                throw new InvalidArgumentException($exception->getMessage());
            }
        };

        foreach ($lines as $line) {
            if ($line['order_detail_id'] === null) {
                continue;
            }

            $detail = $details->get($line['order_detail_id']);

            if ($detail === null) {
                throw new InvalidArgumentException('Enter a valid quantity');
            }

            $kept[$detail->id] = true;
            $product = Product::query()->lockForUpdate()->findOrFail($detail->product_id);
            $oldQuantity = (int) $detail->main_sub_qty;
            $newQuantity = $line['quantity'];

            if ($newQuantity < $oldQuantity) {
                $applyStock($product, function (Product $product) use ($detail, $oldQuantity, $newQuantity, &$costDelta): void {
                    $restored = $product->restoreSoldBatches($detail, $oldQuantity - $newQuantity);
                    $product->restoreSoldStock($oldQuantity - $newQuantity);
                    $costDelta -= $restored['cost'];
                });
            }
        }

        foreach ($details as $detail) {
            if (array_key_exists($detail->id, $kept)) {
                continue;
            }

            $product = Product::query()->lockForUpdate()->findOrFail($detail->product_id);
            $quantity = (int) $detail->main_sub_qty;

            $applyStock($product, function (Product $product) use ($detail, $quantity, &$costDelta): void {
                $restored = $product->restoreSoldBatches($detail, $quantity);
                $product->restoreSoldStock($quantity);
                $costDelta -= $restored['cost'];
            });

            $this->unsellDetailImeis($detail);
            $detail->delete();
        }

        foreach ($lines as $line) {
            if ($line['order_detail_id'] !== null) {
                $detail = $details->get($line['order_detail_id']);

                if ($detail === null) {
                    throw new InvalidArgumentException('Enter a valid quantity');
                }

                $product = Product::query()->lockForUpdate()->findOrFail($detail->product_id);
                $oldQuantity = (int) $detail->main_sub_qty;
                $newQuantity = $line['quantity'];
                $detail->refresh();
                $allocations = $detail->purchase_detail_allocations;

                if ($newQuantity > $oldQuantity) {
                    $applyStock($product, function (Product $product) use ($detail, $oldQuantity, $newQuantity, &$costDelta, &$allocations): void {
                        $allocated = $product->allocateSoldStock($newQuantity - $oldQuantity);
                        $product->recordSoldStock($newQuantity - $oldQuantity);
                        $costDelta += $allocated['cost'];
                        $allocations = array_values(array_merge(
                            $detail->fresh()->purchase_detail_allocations ?? [],
                            $allocated['allocations'],
                        ));
                    });
                }

                $detail->update([
                    'main_sub_qty' => $newQuantity,
                    'qty_in_text' => $line['qty_in_text'],
                    'price' => $line['price'],
                    'net_amount' => $line['net'],
                    'purchase_detail_allocations' => $allocations === [] || $allocations === null ? null : $allocations,
                ]);

                $this->syncDetailImeis($detail, $line['imeis']);

                continue;
            }

            $product = Product::query()->lockForUpdate()->findOrFail($line['product_id']);
            $allocations = null;

            $applyStock($product, function (Product $product) use ($line, &$costDelta, &$allocations): void {
                $allocated = $product->allocateSoldStock($line['quantity']);
                $product->recordSoldStock($line['quantity']);
                $costDelta += $allocated['cost'];
                $allocations = $allocated['allocations'];
            });

            $detail = $this->details()->create([
                'product_id' => $product->id,
                'main_sub_qty' => $line['quantity'],
                'qty_in_text' => $line['qty_in_text'],
                'price' => $line['price'],
                'net_amount' => $line['net'],
                'purchase_detail_allocations' => $allocations === [] ? null : $allocations,
            ]);

            static::sellLineImeis($this, $detail, $line['imeis']);
        }

        return round(max(0, (float) $this->purchase_cost + $costDelta), 2);
    }

    private function collectedCash(): float
    {
        $received = (float) Transition::query()
            ->where('transitionable_type', $this->getMorphClass())
            ->where('transitionable_id', $this->id)
            ->where('type', TransitionType::Received)
            ->sum('amount');
        $spent = (float) Transition::query()
            ->where('transitionable_type', $this->getMorphClass())
            ->where('transitionable_id', $this->id)
            ->where('type', TransitionType::Spent)
            ->sum('amount');

        return round($received - $spent, 2);
    }

    /**
     * @param  list<array{account_id?: int|string|null, amount?: float|string|null}>  $payments
     * @return array<int, float>
     */
    private function revisionPayments(array $payments): array
    {
        $seenAccounts = [];

        foreach ($payments as $payment) {
            $rawAmount = $payment['amount'] ?? 0;

            if (is_string($rawAmount)) {
                $rawAmount = trim($rawAmount);
            }

            if ($rawAmount === '' || $rawAmount === null) {
                $rawAmount = 0;
            }

            if (! is_numeric($rawAmount)) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            $amount = round((float) $rawAmount, 2);
            $accountId = (int) ($payment['account_id'] ?? 0);

            if (! is_finite($amount) || $amount < 0 || $amount > 9999999999.99) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            if ($amount <= 0) {
                continue;
            }

            if ($accountId < 1 || array_key_exists($accountId, $seenAccounts)) {
                throw new InvalidArgumentException($accountId < 1 ? 'Select an account' : 'Each account can be used once');
            }

            $seenAccounts[$accountId] = $amount;
        }

        return $seenAccounts;
    }

    public function canVoid(): bool
    {
        return ! $this->returns()->exists();
    }

    public function void(?string $note = null): void
    {
        DB::transaction(function () use ($note): void {
            $this->refreshForUpdate();
            $this->loadMissing(['details.product']);

            if (! $this->canVoid()) {
                throw new InvalidArgumentException('Cannot delete: this sale has a return.');
            }

            $customer = $this->customer()->firstOrFail();
            $customer->refreshForUpdate();

            $voidDate = now()->toDateString();
            $voidNote = $note ?? 'Sale voided';
            $billLabel = 'Sale #'.$this->invoice_no;
            $receivable = round((float) $this->receivable, 2);

            foreach ($this->details as $detail) {
                $product = $detail->product ?? Product::query()->findOrFail($detail->product_id);

                try {
                    $product->restoreSoldBatches($detail, (int) $detail->main_sub_qty);
                    $product->restoreSoldStock((int) $detail->main_sub_qty);
                } catch (RuntimeException $exception) {
                    throw new InvalidArgumentException($exception->getMessage());
                }
            }

            $this->unsellOrderImeis();

            $customer->ledgers()->create([
                'date' => $voidDate,
                'type' => CustomerLedgerType::Sale,
                'debit' => $receivable,
                'credit' => 0,
                'note' => $voidNote.' — '.$billLabel,
                'ledgerable_type' => $this->getMorphClass(),
                'ledgerable_id' => $this->id,
            ]);

            $receivedTransitions = Transition::query()
                ->where('transitionable_type', $this->getMorphClass())
                ->where('transitionable_id', $this->id)
                ->where('type', TransitionType::Received)
                ->lockForUpdate()
                ->get();
            $spentTransitions = Transition::query()
                ->where('transitionable_type', $this->getMorphClass())
                ->where('transitionable_id', $this->id)
                ->where('type', TransitionType::Spent)
                ->lockForUpdate()
                ->get();
            $receivedTotal = round((float) $receivedTransitions->sum('amount'), 2);
            $spentTotal = round((float) $spentTransitions->sum('amount'), 2);
            $walletStill = round(max(0, (float) $this->paid - $receivedTotal + $spentTotal), 2);

            foreach ($receivedTransitions as $transition) {
                $amount = round((float) $transition->amount, 2);

                if ($amount > 0) {
                    $account = $transition->account()->lockForUpdate()->firstOrFail();
                    $account->decrement('current_balance', $amount);

                    $customer->ledgers()->create([
                        'date' => $voidDate,
                        'type' => CustomerLedgerType::Payment,
                        'debit' => 0,
                        'credit' => $amount,
                        'note' => $voidNote.' — '.$billLabel,
                        'ledgerable_type' => $this->getMorphClass(),
                        'ledgerable_id' => $this->id,
                    ]);
                }

                $transition->delete();
            }

            foreach ($spentTransitions as $transition) {
                $amount = round((float) $transition->amount, 2);

                if ($amount > 0) {
                    $account = $transition->account()->lockForUpdate()->firstOrFail();
                    $account->increment('current_balance', $amount);

                    $customer->ledgers()->create([
                        'date' => $voidDate,
                        'type' => CustomerLedgerType::Receipt,
                        'debit' => $amount,
                        'credit' => 0,
                        'note' => $voidNote.' — '.$billLabel,
                        'ledgerable_type' => $this->getMorphClass(),
                        'ledgerable_id' => $this->id,
                    ]);
                }

                $transition->delete();
            }

            if ($walletStill > 0) {
                $customer->update([
                    'wallet_balance' => round((float) $customer->wallet_balance - $walletStill, 2),
                ]);

                $customer->ledgers()->create([
                    'date' => $voidDate,
                    'type' => CustomerLedgerType::Wallet,
                    'debit' => 0,
                    'credit' => 0,
                    'note' => $voidNote.' — wallet '.money($walletStill).' restored for '.$billLabel,
                    'ledgerable_type' => $this->getMorphClass(),
                    'ledgerable_id' => $this->id,
                ]);
            }

            $this->delete();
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

    public function voidPayment(string $kind, int $id): void
    {
        DB::transaction(function () use ($kind, $id): void {
            $this->refreshForUpdate();

            if ($this->returns()->exists()) {
                throw new InvalidArgumentException('Cannot delete: this sale has a return.');
            }

            $customer = $this->customer()->firstOrFail();
            $customer->refreshForUpdate();

            if ($customer->is_default) {
                throw new InvalidArgumentException('Walk-in customer does not support due.');
            }

            if ($kind === 'cash') {
                $this->voidCashPayment($customer, $id);

                return;
            }

            if ($kind === 'wallet') {
                $this->voidWalletPayment($customer, $id);

                return;
            }

            throw new InvalidArgumentException('This payment cannot be deleted.');
        });
    }

    private function voidCashPayment(Customer $customer, int $id): void
    {
        $transition = Transition::query()
            ->whereKey($id)
            ->where('transitionable_type', $this->getMorphClass())
            ->where('transitionable_id', $this->id)
            ->where('type', TransitionType::Received)
            ->lockForUpdate()
            ->first();

        if ($transition === null) {
            throw new InvalidArgumentException('This payment cannot be deleted.');
        }

        $amount = round((float) $transition->amount, 2);
        $this->reverseCollectedPayment($amount);

        $account = $transition->account()->lockForUpdate()->firstOrFail();
        $account->decrement('current_balance', $amount);
        $transition->delete();

        $customer->ledgers()->create([
            'date' => now()->toDateString(),
            'type' => CustomerLedgerType::Payment,
            'debit' => 0,
            'credit' => $amount,
            'note' => 'Payment deleted — Sale #'.$this->invoice_no,
            'ledgerable_type' => $this->getMorphClass(),
            'ledgerable_id' => $this->id,
        ]);
    }

    private function voidWalletPayment(Customer $customer, int $id): void
    {
        $ledger = $customer->ledgers()
            ->whereKey($id)
            ->where('type', CustomerLedgerType::Wallet)
            ->where('ledgerable_type', $this->getMorphClass())
            ->where('ledgerable_id', $this->id)
            ->where('debit', '>', 0)
            ->lockForUpdate()
            ->first();

        if ($ledger === null) {
            throw new InvalidArgumentException('This payment cannot be deleted.');
        }

        $amount = round((float) $ledger->debit, 2);
        $this->reverseCollectedPayment($amount);

        $customer->update([
            'wallet_balance' => round((float) $customer->wallet_balance - $amount, 2),
        ]);

        $customer->ledgers()->create([
            'date' => now()->toDateString(),
            'type' => CustomerLedgerType::Wallet,
            'debit' => 0,
            'credit' => 0,
            'note' => 'Payment deleted — wallet '.money($amount).' restored for Sale #'.$this->invoice_no,
            'ledgerable_type' => $this->getMorphClass(),
            'ledgerable_id' => $this->id,
        ]);
    }

    private function reverseCollectedPayment(float $amount): void
    {
        $paid = round((float) $this->paid, 2);

        if ($amount <= 0 || $amount > $paid) {
            throw new InvalidArgumentException('This payment cannot be deleted.');
        }

        $due = round((float) $this->due + $amount, 2);

        $this->update([
            'paid' => round($paid - $amount, 2),
            'due' => $due,
            'is_paid' => $due === 0.0,
        ]);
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
     * @param  array<int, array<string, mixed>>  $lines
     * @return Collection<int, Product>
     */
    private static function productsForSaleLines(array $lines): Collection
    {
        $productIds = [];

        foreach ($lines as $line) {
            $productId = (int) ($line['product_id'] ?? 0);

            if ($productId > 0) {
                $productIds[$productId] = $productId;
            }
        }

        if ($productIds === []) {
            return collect();
        }

        return Product::query()
            ->whereIn('id', array_values($productIds))
            ->get()
            ->keyBy('id');
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  Collection<int, Product>  $products
     * @return array<int, list<string>>
     */
    private static function saleImeisByLine(array $lines, Collection $products): array
    {
        $imeisByLine = [];
        $seen = [];

        foreach ($lines as $index => $line) {
            $product = $products->get((int) ($line['product_id'] ?? 0));

            if ($product === null || ! $product->has_imei) {
                $imeisByLine[$index] = [];

                continue;
            }

            $imeis = static::validatedSaleImeis($line['imeis'] ?? null);
            $quantity = (int) ($line['main_sub_qty'] ?? 0);

            if (count($imeis) > ProductImei::MAX_PER_LINE) {
                throw new InvalidArgumentException('A line can include at most 500 IMEIs');
            }

            if (count($imeis) !== $quantity) {
                throw new InvalidArgumentException('IMEI count must match quantity');
            }

            foreach ($imeis as $imei) {
                if (isset($seen[$imei])) {
                    throw new InvalidArgumentException('This IMEI is already added');
                }

                $seen[$imei] = true;
            }

            static::assertUnsoldProductImeis((int) $product->id, $imeis);
            $imeisByLine[$index] = $imeis;
        }

        return $imeisByLine;
    }

    /**
     * @return list<string>
     */
    private static function validatedSaleImeis(mixed $imeis): array
    {
        if (! is_array($imeis) || $imeis === []) {
            throw new InvalidArgumentException('IMEI count must match quantity');
        }

        $validated = [];

        foreach ($imeis as $imei) {
            if (! is_string($imei) && ! is_int($imei)) {
                throw new InvalidArgumentException('Enter a valid IMEI');
            }

            $value = (string) $imei;

            if (! preg_match('/^\d{1,'.ProductImei::MAX_LENGTH.'}$/', $value)) {
                throw new InvalidArgumentException('Enter a valid IMEI');
            }

            $validated[] = $value;
        }

        return $validated;
    }

    /**
     * @param  list<string>  $imeis
     */
    private static function assertUnsoldProductImeis(int $productId, array $imeis): void
    {
        $rows = collect();

        foreach (array_chunk($imeis, ProductImei::MAX_PER_LINE) as $chunk) {
            $rows = $rows->merge(
                ProductImei::query()
                    ->whereIn('imei', $chunk)
                    ->lockForUpdate()
                    ->get(),
            );
        }

        $rows = $rows->keyBy('imei');

        foreach ($imeis as $imei) {
            $row = $rows->get($imei);

            if ($row === null || (int) $row->product_id !== $productId || $row->damage_id !== null) {
                throw new InvalidArgumentException('This IMEI is not in stock');
            }

            if ($row->is_sold) {
                throw new InvalidArgumentException('This IMEI is already sold');
            }
        }
    }

    /**
     * @param  list<string>  $imeis
     */
    private static function sellLineImeis(self $order, OrderDetail $detail, array $imeis): void
    {
        if ($imeis === []) {
            return;
        }

        static::assertUnsoldProductImeis((int) $detail->product_id, $imeis);

        $updated = 0;

        foreach (array_chunk($imeis, ProductImei::MAX_PER_LINE) as $chunk) {
            $updated += ProductImei::query()
                ->where('product_id', $detail->product_id)
                ->whereIn('imei', $chunk)
                ->where('is_sold', false)
                ->whereNull('damage_id')
                ->update([
                    'is_sold' => true,
                    'order_id' => $order->id,
                    'order_detail_id' => $detail->id,
                ]);
        }

        if ($updated !== count($imeis)) {
            throw new InvalidArgumentException('This IMEI is already sold');
        }
    }

    private function unsellOrderImeis(): void
    {
        ProductImei::query()
            ->where('order_id', $this->id)
            ->update([
                'is_sold' => false,
                'order_id' => null,
                'order_detail_id' => null,
            ]);
    }

    private function unsellDetailImeis(OrderDetail $detail): void
    {
        ProductImei::query()
            ->where('order_detail_id', $detail->id)
            ->update([
                'is_sold' => false,
                'order_id' => null,
                'order_detail_id' => null,
            ]);
    }

    /**
     * @param  list<string>  $imeis
     */
    private function unsellImeis(array $imeis): void
    {
        if ($imeis === []) {
            return;
        }

        foreach (array_chunk($imeis, ProductImei::MAX_PER_LINE) as $chunk) {
            ProductImei::query()
                ->where('order_id', $this->id)
                ->whereIn('imei', $chunk)
                ->update([
                    'is_sold' => false,
                    'order_id' => null,
                    'order_detail_id' => null,
                ]);
        }
    }

    /**
     * @return list<string>
     */
    private function returnImeisForDetail(OrderDetail $detail, mixed $imeis, int $quantity): array
    {
        $sold = ProductImei::query()
            ->where('order_detail_id', $detail->id)
            ->where('is_sold', true)
            ->lockForUpdate()
            ->pluck('imei')
            ->all();

        if ($sold === []) {
            return [];
        }

        $validated = static::validatedSaleImeis($imeis);

        if (count($validated) !== $quantity) {
            throw new InvalidArgumentException('IMEI count must match quantity');
        }

        if (count($validated) !== count(array_unique($validated))) {
            throw new InvalidArgumentException('This IMEI is already added');
        }

        $soldLookup = array_fill_keys($sold, true);

        foreach ($validated as $imei) {
            if (! isset($soldLookup[$imei])) {
                throw new InvalidArgumentException('This IMEI is not in stock');
            }
        }

        return $validated;
    }

    /**
     * @return list<string>
     */
    private function revisionImeisForLine(Product $product, ?OrderDetail $detail, mixed $imeis): array
    {
        $current = $detail === null
            ? []
            : ProductImei::query()
                ->where('order_detail_id', $detail->id)
                ->pluck('imei')
                ->all();

        $validated = static::validatedSaleImeis($imeis);
        $seen = [];

        foreach ($validated as $imei) {
            if (isset($seen[$imei])) {
                throw new InvalidArgumentException('This IMEI is already added');
            }

            $seen[$imei] = true;
        }

        $currentLookup = array_fill_keys($current, true);
        $added = [];

        foreach ($validated as $imei) {
            if (! isset($currentLookup[$imei])) {
                $added[] = $imei;
            }
        }

        if ($added !== []) {
            static::assertUnsoldProductImeis((int) $product->id, $added);
        }

        return $validated;
    }

    /**
     * @param  list<string>  $imeis
     */
    private function syncDetailImeis(OrderDetail $detail, array $imeis): void
    {
        $current = ProductImei::query()
            ->where('order_detail_id', $detail->id)
            ->pluck('imei')
            ->all();
        $next = array_fill_keys($imeis, true);
        $removed = [];

        foreach ($current as $imei) {
            if (! isset($next[$imei])) {
                $removed[] = $imei;
            }
        }

        $this->unsellImeis($removed);

        $currentLookup = array_fill_keys($current, true);
        $added = [];

        foreach ($imeis as $imei) {
            if (! isset($currentLookup[$imei])) {
                $added[] = $imei;
            }
        }

        static::sellLineImeis($this, $detail, $added);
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
