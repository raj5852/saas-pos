<?php

namespace App\Models;

use App\Enums\SupplierLedgerType;
use App\Enums\TransitionType;
use App\Models\Concerns\BelongsToTenant;
use App\Services\StockInTextConverter;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

#[Fillable([
    'date',
    'supplier_id',
    'bill_no',
    'payable',
    'paid',
    'due',
    'is_opening',
])]
class Purchase extends Model
{
    public const MAX_PURCHASE_LINES = 50;

    use BelongsToTenant;

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function booted(): void
    {
        static::creating(function (Purchase $purchase): void {
            if (blank($purchase->uuid)) {
                $purchase->uuid = get_uuid();
            }
        });
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return HasMany<PurchaseDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(PurchaseDetail::class);
    }

    /**
     * @return HasMany<ProductImei, $this>
     */
    public function imeis(): HasMany
    {
        return $this->hasMany(ProductImei::class)->orderBy('imei');
    }

    public static function nextBillNo(): int
    {
        return Setting::allocatePurchaseBillNo();
    }

    /**
     * @param  array<int, array{
     *     product_id: int,
     *     quantity_in_sub_units: int,
     *     qty_in_text: string,
     *     purchase_rate: float,
     *     net_purchase_rate: float,
     *     imeis?: list<string>,
     * }>  $lines
     * @param  array<int, array{account_id: int, amount: float}>  $payments
     */
    public static function record(
        Supplier $supplier,
        string $date,
        array $lines,
        array $payments,
        float $walletPaid,
        ?string $note,
    ): self {
        return DB::transaction(function () use ($supplier, $date, $lines, $payments, $walletPaid, $note): self {
            $supplier->refreshForUpdate();

            $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

            if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $date) {
                throw new InvalidArgumentException('Enter a valid purchase date');
            }

            if ($note !== null && mb_strlen($note) > 1000) {
                throw new InvalidArgumentException('Note is too long');
            }

            if (! is_finite($walletPaid) || $walletPaid < 0 || $walletPaid > 9999999999.99) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            foreach ($lines as $line) {
                $quantity = (int) ($line['quantity_in_sub_units'] ?? 0);
                $rate = (float) ($line['purchase_rate'] ?? -1);
                $net = (float) ($line['net_purchase_rate'] ?? -1);

                if ($quantity < 1 || $quantity > 999_999 || ! is_finite($rate) || $rate < 0 || $rate > 9999999999.99 || ! is_finite($net) || $net < 0 || $net > 9999999999.99) {
                    throw new InvalidArgumentException('Enter a valid quantity');
                }
            }

            foreach ($payments as $payment) {
                $amount = (float) ($payment['amount'] ?? -1);

                if (! is_finite($amount) || $amount < 0 || $amount > 9999999999.99) {
                    throw new InvalidArgumentException('Enter a valid amount');
                }
            }

            $payable = round(array_sum(array_map(
                fn (array $line): float => (float) $line['net_purchase_rate'],
                $lines,
            )), 2);
            $cashPaid = round(array_sum(array_map(
                fn (array $payment): float => (float) $payment['amount'],
                $payments,
            )), 2);
            $walletPaid = round(max(0, $walletPaid), 2);
            $advance = round(max(0, (float) $supplier->wallet_balance), 2);

            if ($lines === []) {
                throw new InvalidArgumentException('Please select product first');
            }

            if (count($lines) > self::MAX_PURCHASE_LINES) {
                throw new InvalidArgumentException('A purchase can include at most 50 products.');
            }

            if ($payable <= 0) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            if ($walletPaid > $advance) {
                throw new InvalidArgumentException('Supplier wallet payment cannot exceed the advance');
            }

            if (round($cashPaid + $walletPaid, 2) > $payable) {
                throw new InvalidArgumentException('Pay amount cannot exceed total payable');
            }

            $products = static::productsForLines($lines);
            $imeisByLine = static::imeisByLine($lines, $products);

            $purchase = static::query()->create([
                'date' => $date,
                'supplier_id' => $supplier->id,
                'bill_no' => static::nextBillNo(),
                'payable' => $payable,
                'paid' => round($cashPaid + $walletPaid, 2),
                'due' => round($payable - $cashPaid - $walletPaid, 2),
                'is_opening' => false,
            ]);

            $imeiRows = [];
            $tenantId = Auth::user()?->tenant_id;
            $now = now();

            foreach ($lines as $index => $line) {
                $detail = PurchaseDetail::query()->create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $line['product_id'],
                    'quantity_in_sub_units' => $line['quantity_in_sub_units'],
                    'qty_in_text' => $line['qty_in_text'],
                    'purchase_rate' => $line['purchase_rate'],
                    'net_purchase_rate' => $line['net_purchase_rate'],
                ]);

                foreach ($imeisByLine[$index] ?? [] as $imei) {
                    $imeiRows[] = [
                        'product_id' => $detail->product_id,
                        'imei' => $imei,
                        'purchase_id' => $purchase->id,
                        'purchase_detail_id' => $detail->id,
                        'is_sold' => false,
                        'order_id' => null,
                        'order_detail_id' => null,
                        'tenant_id' => $tenantId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $product = $products->get((int) $line['product_id'])
                    ?? Product::query()->findOrFail($line['product_id']);
                $product->addPurchasedStock((int) $line['quantity_in_sub_units']);
            }

            static::insertImeis($imeiRows);

            if ($walletPaid > 0) {
                $supplier->update([
                    'wallet_balance' => round((float) $supplier->wallet_balance - $walletPaid, 2),
                ]);
            }

            $supplier->ledgers()->create([
                'date' => $date,
                'type' => SupplierLedgerType::Purchase,
                'debit' => 0,
                'credit' => $payable,
                'note' => $note,
                'ledgerable_type' => $purchase->getMorphClass(),
                'ledgerable_id' => $purchase->id,
            ]);

            foreach ($payments as $payment) {
                $amount = round((float) $payment['amount'], 2);

                if ($amount <= 0) {
                    continue;
                }

                $account = Account::requireEnabled((int) $payment['account_id'], 'Please select a transaction account');
                $transition = $account->spendOnPurchase($purchase, $amount, $note, $date);

                $supplier->ledgers()->create([
                    'date' => $date,
                    'type' => SupplierLedgerType::Payment,
                    'debit' => $amount,
                    'credit' => 0,
                    'note' => $note,
                    'ledgerable_type' => $transition->getMorphClass(),
                    'ledgerable_id' => $transition->id,
                ]);
            }

            $purchase->recordWalletUse($supplier, $date, $walletPaid, $note);

            return $purchase;
        });
    }

    /**
     * @param  array<int, array{account_id: int, amount: float}>  $payments
     */
    public function payDue(array $payments, float $walletPaid, string $date, ?string $note): self
    {
        return DB::transaction(function () use ($payments, $walletPaid, $date, $note): self {
            $this->refreshForUpdate();

            $supplier = $this->supplier()->firstOrFail();
            $supplier->refreshForUpdate();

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
            $advance = round(max(0, (float) $supplier->wallet_balance), 2);
            $paying = round($cashPaid + $walletPaid, 2);

            if ($due <= 0) {
                throw new InvalidArgumentException('This bill has no due');
            }

            if ($paying <= 0) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            if ($walletPaid > $advance) {
                throw new InvalidArgumentException('Supplier wallet payment cannot exceed the advance');
            }

            if ($paying > $due) {
                throw new InvalidArgumentException('Pay amount cannot exceed total payable');
            }

            $this->update([
                'paid' => round((float) $this->paid + $paying, 2),
                'due' => round($due - $paying, 2),
            ]);

            if ($walletPaid > 0) {
                $supplier->update([
                    'wallet_balance' => round((float) $supplier->wallet_balance - $walletPaid, 2),
                ]);
            }

            foreach ($seenAccounts as $accountId => $amount) {
                $account = Account::requireEnabled((int) $accountId, 'Please select a transaction account');
                $transition = $account->spendOnPurchase($this, $amount, $note, $date);

                $supplier->ledgers()->create([
                    'date' => $date,
                    'type' => SupplierLedgerType::Payment,
                    'debit' => $amount,
                    'credit' => 0,
                    'note' => $note,
                    'ledgerable_type' => $transition->getMorphClass(),
                    'ledgerable_id' => $transition->id,
                ]);
            }

            $this->recordWalletUse($supplier, $date, $walletPaid, $note);

            return $this;
        });
    }

    /**
     * @param  list<array{
     *     purchase_detail_id?: int|string|null,
     *     product_id?: int|string|null,
     *     qty_main?: int|string|null,
     *     qty_sub?: int|string|null,
     *     rate?: float|string|null,
     * }>  $lines
     * @return array{mode: string, amount: float}
     */
    public function revisionPreview(array $lines): array
    {
        $this->guardEditableSupplier();

        $breakdown = $this->revisionBreakdown($lines);

        return [
            'mode' => $breakdown['mode'],
            'amount' => $breakdown['amount'],
        ];
    }

    /**
     * @param  list<array{
     *     purchase_detail_id?: int|string|null,
     *     product_id?: int|string|null,
     *     qty_main?: int|string|null,
     *     qty_sub?: int|string|null,
     *     rate?: float|string|null,
     *     imeis?: list<string>,
     * }>  $lines
     * @param  list<array{account_id?: int|string|null, amount?: float|string|null}>  $payments
     */
    public function revise(array $lines, array $payments = [], ?int $refundAccountId = null): self
    {
        return DB::transaction(function () use ($lines, $payments, $refundAccountId): self {
            $this->refreshForUpdate();

            $supplier = $this->supplier()->lockForUpdate()->firstOrFail();

            if ($supplier->is_default) {
                throw new InvalidArgumentException('Cannot update: the default supplier cannot be edited.');
            }

            $breakdown = $this->revisionBreakdown($lines);
            $cashOut = round(array_sum($this->revisionPayments($payments)), 2);

            if ($cashOut > $breakdown['collectible']) {
                throw new InvalidArgumentException('Pay amount cannot exceed total payable');
            }

            $this->applyRevisionLines($breakdown['lines']);

            if ($breakdown['refund_cash'] > 0 && $refundAccountId === null) {
                throw new InvalidArgumentException('Select an account');
            }

            $paid = round((float) $this->paid + $cashOut - $breakdown['refund_cash'] - $breakdown['wallet_restore'], 2);
            $payable = $breakdown['payable'];
            $due = round($payable - $paid, 2);
            $today = now()->toDateString();
            $note = 'Purchase updated — Purchase #'.$this->bill_no;
            $oldPayable = round((float) $this->payable, 2);

            $this->update([
                'payable' => $payable,
                'paid' => $paid,
                'due' => $due,
            ]);

            $difference = round($payable - $oldPayable, 2);

            if ($difference > 0) {
                $supplier->ledgers()->create([
                    'date' => $today,
                    'type' => SupplierLedgerType::Purchase,
                    'debit' => 0,
                    'credit' => $difference,
                    'note' => $note,
                    'ledgerable_type' => $this->getMorphClass(),
                    'ledgerable_id' => $this->id,
                ]);
            } elseif ($difference < 0) {
                $supplier->ledgers()->create([
                    'date' => $today,
                    'type' => SupplierLedgerType::Purchase,
                    'debit' => round(abs($difference), 2),
                    'credit' => 0,
                    'note' => $note,
                    'ledgerable_type' => $this->getMorphClass(),
                    'ledgerable_id' => $this->id,
                ]);
            }

            foreach ($this->revisionPayments($payments) as $accountId => $amount) {
                $account = Account::requireEnabled((int) $accountId, 'Select an account');

                $transition = $account->spendOnPurchase($this, $amount, $note, $today);

                $supplier->ledgers()->create([
                    'date' => $today,
                    'type' => SupplierLedgerType::Payment,
                    'debit' => $amount,
                    'credit' => 0,
                    'note' => $note,
                    'ledgerable_type' => $transition->getMorphClass(),
                    'ledgerable_id' => $transition->id,
                ]);
            }

            if ($breakdown['refund_cash'] > 0) {
                $account = Account::requireEnabled((int) $refundAccountId, 'Select an account');

                $transition = $account->receiveOnPurchase($this, $breakdown['refund_cash'], $note, $today);

                $supplier->ledgers()->create([
                    'date' => $today,
                    'type' => SupplierLedgerType::Receipt,
                    'debit' => 0,
                    'credit' => $breakdown['refund_cash'],
                    'note' => $note,
                    'ledgerable_type' => $transition->getMorphClass(),
                    'ledgerable_id' => $transition->id,
                ]);
            }

            if ($breakdown['wallet_restore'] > 0) {
                $supplier->update([
                    'wallet_balance' => round((float) $supplier->wallet_balance + $breakdown['wallet_restore'], 2),
                ]);

                $supplier->ledgers()->create([
                    'date' => $today,
                    'type' => SupplierLedgerType::Wallet,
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

    private function guardEditableSupplier(): void
    {
        $this->loadMissing('supplier');

        if ($this->supplier?->is_default) {
            throw new InvalidArgumentException('Cannot update: the default supplier cannot be edited.');
        }
    }

    /**
     * @param  list<array{
     *     purchase_detail_id?: int|string|null,
     *     product_id?: int|string|null,
     *     qty_main?: int|string|null,
     *     qty_sub?: int|string|null,
     *     rate?: float|string|null,
     *     imeis?: list<string>,
     * }>  $lines
     * @return array{
     *     lines: list<array{purchase_detail_id: ?int, product_id: int, quantity: int, rate: float, net: float, qty_in_text: string, imeis: list<string>}>,
     *     payable: float,
     *     collectible: float,
     *     refund_cash: float,
     *     wallet_restore: float,
     *     mode: string,
     *     amount: float,
     * }
     */
    private function revisionBreakdown(array $lines): array
    {
        $prepared = $this->preparedRevisionLines($lines);
        $payable = round(array_sum(array_map(
            fn (array $line): float => $line['net'],
            $prepared,
        )), 2);

        if ($payable <= 0) {
            throw new InvalidArgumentException('Enter a valid amount');
        }

        $oldPayable = round((float) $this->payable, 2);
        $paid = round((float) $this->paid, 2);
        $increase = round(max(0, $payable - $oldPayable), 2);
        $collectible = round(min($increase, max(0, $payable - $paid)), 2);
        $overpayment = round(max(0, $paid - $payable), 2);
        $netCash = $this->spentCash();
        $walletApplied = round(max(0, $paid - $netCash), 2);
        $walletRestore = round(min($overpayment, $walletApplied), 2);
        $refundCash = round(min($overpayment - $walletRestore, max(0, $netCash)), 2);
        $mode = 'save';
        $amount = 0.0;

        if ($collectible > 0) {
            $mode = 'pay';
            $amount = $collectible;
        } elseif ($refundCash > 0) {
            $mode = 'refund';
            $amount = $refundCash;
        }

        return [
            'lines' => $prepared,
            'payable' => $payable,
            'collectible' => $collectible,
            'refund_cash' => $refundCash,
            'wallet_restore' => $walletRestore,
            'mode' => $mode,
            'amount' => $amount,
        ];
    }

    /**
     * @param  list<array{
     *     purchase_detail_id?: int|string|null,
     *     product_id?: int|string|null,
     *     qty_main?: int|string|null,
     *     qty_sub?: int|string|null,
     *     rate?: float|string|null,
     *     imeis?: list<string>,
     * }>  $lines
     * @return list<array{purchase_detail_id: ?int, product_id: int, quantity: int, rate: float, net: float, qty_in_text: string, imeis: list<string>}>
     */
    private function preparedRevisionLines(array $lines): array
    {
        if ($lines === []) {
            throw new InvalidArgumentException('Please select product first');
        }

        if (count($lines) > self::MAX_PURCHASE_LINES) {
            throw new InvalidArgumentException('A purchase can include at most 50 products.');
        }

        $prepared = [];
        $seenDetails = [];
        $seenImeis = [];
        $converter = app(StockInTextConverter::class);

        foreach ($lines as $line) {
            $detailId = $line['purchase_detail_id'] ?? null;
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
                    || ProductImei::query()->where('purchase_detail_id', $detail->id)->exists()
                    || (is_array($line['imeis'] ?? null) && $line['imeis'] !== []);

                if ($tracksImeis) {
                    $imeis = $this->revisionImeisForLine($detail, $line['imeis'] ?? null);
                    $quantity = count($imeis);
                }
            }

            $rate = $line['rate'] ?? null;

            if (is_string($rate)) {
                $rate = trim($rate);
            }

            if ($quantity < 1 || $quantity > 999_999 || ! is_numeric($rate)) {
                throw new InvalidArgumentException($quantity < 1 || $quantity > 999_999 ? 'Enter a valid quantity' : 'Enter a valid amount');
            }

            $rate = round((float) $rate, 2);

            if (! is_finite($rate) || $rate < 0 || $rate > 9999999999.99) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            $net = $hasSubUnit
                ? round(($rate * $quantity) / $factor, 2)
                : round($rate * $quantity, 2);

            if ($net < 0 || $net > 9999999999.99) {
                throw new InvalidArgumentException('Enter a valid amount');
            }

            $mainUnit = $product->main_unit_name ?: 'pc';
            $qtyInText = $hasSubUnit
                ? $converter->fromSubUnitTotal($quantity, $factor, $mainUnit, (string) $product->sub_unit_name)
                : $converter->fromMainUnitOnly($quantity, $mainUnit);

            foreach ($imeis as $imei) {
                if (isset($seenImeis[$imei])) {
                    throw new InvalidArgumentException('This IMEI is already added');
                }

                $seenImeis[$imei] = true;
            }

            $prepared[] = [
                'purchase_detail_id' => $detailId,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'rate' => $rate,
                'net' => $net,
                'qty_in_text' => $qtyInText,
                'imeis' => $imeis,
            ];
        }

        return $prepared;
    }

    /**
     * @param  list<array{purchase_detail_id: ?int, product_id: int, quantity: int, rate: float, net: float, qty_in_text: string, imeis: list<string>}>  $lines
     */
    private function applyRevisionLines(array $lines): void
    {
        $details = $this->details()->lockForUpdate()->get()->keyBy('id');
        $kept = [];

        $moveStock = function (Product $product, int $difference): void {
            try {
                if ($difference > 0) {
                    $product->addPurchasedStock($difference);
                } elseif ($difference < 0) {
                    $product->removePurchasedStock(abs($difference));
                } else {
                    $inventory = $product->inventory()->lockForUpdate()->first();

                    if ($inventory !== null) {
                        $inventory->update([
                            'purchase_value' => $product->remainingPurchaseValue((int) $inventory->available_stock),
                        ]);
                    }
                }
            } catch (RuntimeException $exception) {
                throw new InvalidArgumentException($exception->getMessage());
            }
        };

        foreach ($lines as $line) {
            if ($line['purchase_detail_id'] === null) {
                continue;
            }

            $detail = $details->get($line['purchase_detail_id']);

            if ($detail === null) {
                throw new InvalidArgumentException('Enter a valid quantity');
            }

            $kept[$detail->id] = true;
            $oldQuantity = (int) $detail->quantity_in_sub_units;
            $available = (int) $detail->available_main_sub_qty;
            $used = $oldQuantity - $available;
            $newQuantity = $line['quantity'];

            if ($newQuantity < $used) {
                throw new InvalidArgumentException('Cannot update: purchase stock has been used.');
            }

            $detail->update([
                'quantity_in_sub_units' => $newQuantity,
                'available_main_sub_qty' => $available + ($newQuantity - $oldQuantity),
                'qty_in_text' => $line['qty_in_text'],
                'purchase_rate' => $line['rate'],
                'net_purchase_rate' => $line['net'],
            ]);

            $product = Product::query()->lockForUpdate()->findOrFail($detail->product_id);
            $moveStock($product, $newQuantity - $oldQuantity);
        }

        foreach ($details as $detail) {
            if (array_key_exists($detail->id, $kept)) {
                continue;
            }

            if ((int) $detail->available_main_sub_qty !== (int) $detail->quantity_in_sub_units) {
                throw new InvalidArgumentException('Cannot update: purchase stock has been used.');
            }

            if (ProductImei::query()->where('purchase_detail_id', $detail->id)->where(function ($query): void {
                $query->where('is_sold', true)->orWhereNotNull('damage_id');
            })->exists()) {
                throw new InvalidArgumentException('Cannot update: purchase stock has been used.');
            }

            $quantity = (int) $detail->quantity_in_sub_units;
            $product = Product::query()->lockForUpdate()->findOrFail($detail->product_id);
            $detail->update(['available_main_sub_qty' => 0]);
            $moveStock($product, -$quantity);
            $detail->delete();
        }

        foreach ($lines as $line) {
            if ($line['purchase_detail_id'] === null) {
                continue;
            }

            $detail = $details->get($line['purchase_detail_id']);

            if ($detail === null) {
                throw new InvalidArgumentException('Enter a valid quantity');
            }

            $this->deleteRemovedDetailImeis($detail, $line['imeis']);
        }

        foreach ($lines as $line) {
            if ($line['purchase_detail_id'] === null) {
                continue;
            }

            $detail = $details->get($line['purchase_detail_id']);

            if ($detail === null) {
                throw new InvalidArgumentException('Enter a valid quantity');
            }

            $this->insertAddedDetailImeis($detail, $line['imeis']);
        }

        foreach ($lines as $line) {
            if ($line['purchase_detail_id'] !== null) {
                continue;
            }

            $product = Product::query()->lockForUpdate()->findOrFail($line['product_id']);

            $detail = $this->details()->create([
                'product_id' => $product->id,
                'quantity_in_sub_units' => $line['quantity'],
                'qty_in_text' => $line['qty_in_text'],
                'purchase_rate' => $line['rate'],
                'net_purchase_rate' => $line['net'],
            ]);

            $moveStock($product, $line['quantity']);
            $this->insertAddedDetailImeis($detail, $line['imeis']);
        }
    }

    private function spentCash(): float
    {
        $spent = (float) Transition::query()
            ->where('transitionable_type', $this->getMorphClass())
            ->where('transitionable_id', $this->id)
            ->where('type', TransitionType::Spent)
            ->sum('amount');
        $received = (float) Transition::query()
            ->where('transitionable_type', $this->getMorphClass())
            ->where('transitionable_id', $this->id)
            ->where('type', TransitionType::Received)
            ->sum('amount');

        return round($spent - $received, 2);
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
        return ! $this->details()
            ->get()
            ->contains(fn (PurchaseDetail $detail): bool => (int) $detail->available_main_sub_qty
                !== (int) $detail->quantity_in_sub_units);
    }

    public function void(?string $note = null): void
    {
        DB::transaction(function () use ($note): void {
            $this->refreshForUpdate();
            $this->loadMissing(['details.product']);

            if (! $this->canVoid()) {
                throw new InvalidArgumentException('Cannot delete: purchase stock has been used.');
            }

            $supplier = $this->supplier()->firstOrFail();
            $supplier->refreshForUpdate();

            $voidDate = now()->toDateString();
            $voidNote = $note ?? 'Purchase voided';
            $billLabel = 'Purchase #'.$this->bill_no;
            $payable = round((float) $this->payable, 2);

            foreach ($this->details as $detail) {
                $detail->update(['available_main_sub_qty' => 0]);

                $product = $detail->product ?? Product::query()->findOrFail($detail->product_id);
                $product->removePurchasedStock((int) $detail->quantity_in_sub_units);
            }

            $supplier->ledgers()->create([
                'date' => $voidDate,
                'type' => SupplierLedgerType::Purchase,
                'debit' => $payable,
                'credit' => 0,
                'note' => $voidNote.' — '.$billLabel,
                'ledgerable_type' => $this->getMorphClass(),
                'ledgerable_id' => $this->id,
            ]);

            $spentTransitions = Transition::query()
                ->where('transitionable_type', $this->getMorphClass())
                ->where('transitionable_id', $this->id)
                ->where('type', TransitionType::Spent)
                ->lockForUpdate()
                ->get();
            $receivedTransitions = Transition::query()
                ->where('transitionable_type', $this->getMorphClass())
                ->where('transitionable_id', $this->id)
                ->where('type', TransitionType::Received)
                ->lockForUpdate()
                ->get();
            $spentTotal = round((float) $spentTransitions->sum('amount'), 2);
            $receivedTotal = round((float) $receivedTransitions->sum('amount'), 2);
            $walletDebits = round((float) $supplier->ledgers()
                ->where('type', SupplierLedgerType::Wallet)
                ->where('ledgerable_type', $this->getMorphClass())
                ->where('ledgerable_id', $this->id)
                ->sum('debit'), 2);
            $walletStill = round(min($walletDebits, max(0, (float) $this->paid - $spentTotal + $receivedTotal)), 2);

            foreach ($spentTransitions as $transition) {
                $amount = round((float) $transition->amount, 2);

                if ($amount > 0) {
                    $account = $transition->account()->lockForUpdate()->firstOrFail();
                    $account->increment('current_balance', $amount);

                    $supplier->ledgers()->create([
                        'date' => $voidDate,
                        'type' => SupplierLedgerType::Receipt,
                        'debit' => 0,
                        'credit' => $amount,
                        'note' => $voidNote.' — '.$billLabel,
                        'ledgerable_type' => $this->getMorphClass(),
                        'ledgerable_id' => $this->id,
                    ]);
                }

                $transition->delete();
            }

            $paymentsOnPurchase = $supplier->ledgers()
                ->where('type', SupplierLedgerType::Payment)
                ->where('ledgerable_type', $this->getMorphClass())
                ->where('ledgerable_id', $this->id)
                ->get();

            foreach ($receivedTransitions as $transition) {
                $amount = round((float) $transition->amount, 2);

                if ($amount > 0) {
                    $account = $transition->account()->lockForUpdate()->firstOrFail();
                    $account->decrement('current_balance', $amount);

                    $supplier->ledgers()->create([
                        'date' => $voidDate,
                        'type' => SupplierLedgerType::Payment,
                        'debit' => $amount,
                        'credit' => 0,
                        'note' => $voidNote.' — '.$billLabel,
                        'ledgerable_type' => $this->getMorphClass(),
                        'ledgerable_id' => $this->id,
                    ]);
                }

                $transition->delete();
            }

            foreach ($paymentsOnPurchase as $payment) {
                $amount = round((float) $payment->debit, 2);

                if ($amount <= 0) {
                    continue;
                }

                $supplier->ledgers()->create([
                    'date' => $voidDate,
                    'type' => SupplierLedgerType::Receipt,
                    'debit' => 0,
                    'credit' => $amount,
                    'note' => $voidNote.' — '.$billLabel,
                    'ledgerable_type' => $this->getMorphClass(),
                    'ledgerable_id' => $this->id,
                ]);
            }

            if ($walletStill > 0) {
                $supplier->update([
                    'wallet_balance' => round((float) $supplier->wallet_balance + $walletStill, 2),
                ]);

                $supplier->ledgers()->create([
                    'date' => $voidDate,
                    'type' => SupplierLedgerType::Wallet,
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

    public function voidPayment(string $kind, int $id): void
    {
        DB::transaction(function () use ($kind, $id): void {
            $this->refreshForUpdate();

            $supplier = $this->supplier()->firstOrFail();
            $supplier->refreshForUpdate();

            if ($kind === 'cash') {
                $this->voidCashPayment($supplier, $id);

                return;
            }

            if ($kind === 'wallet') {
                $this->voidWalletPayment($supplier, $id);

                return;
            }

            throw new InvalidArgumentException('This payment cannot be deleted.');
        });
    }

    private function voidCashPayment(Supplier $supplier, int $id): void
    {
        $transition = Transition::query()
            ->whereKey($id)
            ->where('transitionable_type', $this->getMorphClass())
            ->where('transitionable_id', $this->id)
            ->where('type', TransitionType::Spent)
            ->lockForUpdate()
            ->first();

        if ($transition === null) {
            throw new InvalidArgumentException('This payment cannot be deleted.');
        }

        $amount = round((float) $transition->amount, 2);
        $this->reversePaidAmount($amount);

        $account = $transition->account()->lockForUpdate()->firstOrFail();
        $account->increment('current_balance', $amount);
        $transition->delete();

        $supplier->ledgers()->create([
            'date' => now()->toDateString(),
            'type' => SupplierLedgerType::Receipt,
            'debit' => 0,
            'credit' => $amount,
            'note' => 'Payment deleted — Purchase #'.$this->bill_no,
            'ledgerable_type' => $this->getMorphClass(),
            'ledgerable_id' => $this->id,
        ]);
    }

    private function voidWalletPayment(Supplier $supplier, int $id): void
    {
        $ledger = $supplier->ledgers()
            ->whereKey($id)
            ->where('type', SupplierLedgerType::Wallet)
            ->where('ledgerable_type', $this->getMorphClass())
            ->where('ledgerable_id', $this->id)
            ->where('debit', '>', 0)
            ->lockForUpdate()
            ->first();

        if ($ledger === null) {
            throw new InvalidArgumentException('This payment cannot be deleted.');
        }

        if (in_array($ledger->id, $this->voidedWalletLedgerIds(), true)) {
            throw new InvalidArgumentException('This payment cannot be deleted.');
        }

        $amount = round((float) $ledger->debit, 2);
        $this->reversePaidAmount($amount);

        $supplier->update([
            'wallet_balance' => round((float) $supplier->wallet_balance + $amount, 2),
        ]);

        $supplier->ledgers()->create([
            'date' => now()->toDateString(),
            'type' => SupplierLedgerType::Wallet,
            'debit' => 0,
            'credit' => 0,
            'note' => 'Payment deleted — wallet '.money($amount).' restored for Purchase #'.$this->bill_no.' (ledger '.$ledger->id.')',
            'ledgerable_type' => $this->getMorphClass(),
            'ledgerable_id' => $this->id,
        ]);
    }

    /**
     * @return list<int>
     */
    public function voidedWalletLedgerIds(): array
    {
        $supplier = $this->supplier;

        if ($supplier === null) {
            return [];
        }

        $notes = $supplier->ledgers()
            ->where('type', SupplierLedgerType::Wallet)
            ->where('ledgerable_type', $this->getMorphClass())
            ->where('ledgerable_id', $this->id)
            ->where('debit', 0)
            ->where('credit', 0)
            ->where('note', 'like', 'Payment deleted — wallet%')
            ->orderBy('id')
            ->pluck('note');

        $explicit = [];
        $legacyAmounts = [];

        foreach ($notes as $note) {
            $note = (string) $note;

            if (preg_match('/\(ledger (\d+)\)/', $note, $matches) === 1) {
                $explicit[] = (int) $matches[1];

                continue;
            }

            if (preg_match('/wallet ৳([\d,]+\.\d{2})/', $note, $matches) === 1) {
                $legacyAmounts[] = round((float) str_replace(',', '', $matches[1]), 2);
            }
        }

        if ($legacyAmounts === []) {
            return $explicit;
        }

        $voided = $explicit;

        $debits = $supplier->ledgers()
            ->where('type', SupplierLedgerType::Wallet)
            ->where('ledgerable_type', $this->getMorphClass())
            ->where('ledgerable_id', $this->id)
            ->where('debit', '>', 0)
            ->orderBy('date')
            ->orderBy('id')
            ->get(['id', 'debit']);

        foreach ($debits as $debit) {
            if (in_array($debit->id, $voided, true)) {
                continue;
            }

            $amount = round((float) $debit->debit, 2);

            foreach ($legacyAmounts as $index => $legacyAmount) {
                if ($legacyAmount !== $amount) {
                    continue;
                }

                unset($legacyAmounts[$index]);
                $voided[] = $debit->id;

                break;
            }
        }

        return $voided;
    }

    private function reversePaidAmount(float $amount): void
    {
        $paid = round((float) $this->paid, 2);

        if ($amount <= 0 || $amount > $paid) {
            throw new InvalidArgumentException('This payment cannot be deleted.');
        }

        $this->update([
            'paid' => round($paid - $amount, 2),
            'due' => round((float) $this->due + $amount, 2),
        ]);
    }

    private function recordWalletUse(Supplier $supplier, string $date, float $walletPaid, ?string $note): void
    {
        if ($walletPaid <= 0) {
            return;
        }

        $supplier->ledgers()->create([
            'date' => $date,
            'type' => SupplierLedgerType::Wallet,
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
    private static function productsForLines(array $lines): Collection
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
    private static function imeisByLine(array $lines, Collection $products): array
    {
        $imeisByLine = [];
        $seen = [];

        foreach ($lines as $index => $line) {
            $product = $products->get((int) ($line['product_id'] ?? 0));

            if ($product === null || ! $product->has_imei) {
                $imeisByLine[$index] = [];

                continue;
            }

            $imeis = static::validatedLineImeis($line['imeis'] ?? null);
            $quantity = (int) ($line['quantity_in_sub_units'] ?? 0);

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

            $imeisByLine[$index] = $imeis;
        }

        if ($seen !== [] && static::shopHasAnyImei(array_keys($seen))) {
            throw new InvalidArgumentException('This IMEI already exists');
        }

        return $imeisByLine;
    }

    /**
     * @return list<string>
     */
    private static function validatedLineImeis(mixed $imeis): array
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
    private static function shopHasAnyImei(array $imeis): bool
    {
        foreach (array_chunk($imeis, ProductImei::MAX_PER_LINE) as $chunk) {
            if (ProductImei::query()->whereIn('imei', $chunk)->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function revisionImeisForLine(?PurchaseDetail $detail, mixed $imeis): array
    {
        $validated = static::validatedLineImeis($imeis);
        $seen = [];

        if (count($validated) > ProductImei::MAX_PER_LINE) {
            throw new InvalidArgumentException('A line can include at most 500 IMEIs');
        }

        foreach ($validated as $imei) {
            if (isset($seen[$imei])) {
                throw new InvalidArgumentException('This IMEI is already added');
            }

            $seen[$imei] = true;
        }

        if ($detail === null) {
            return $validated;
        }

        $current = ProductImei::query()
            ->where('purchase_detail_id', $detail->id)
            ->lockForUpdate()
            ->get()
            ->keyBy('imei');
        $next = array_fill_keys($validated, true);

        foreach ($current as $imei => $row) {
            if (! isset($next[$imei]) && $row->is_sold) {
                throw new InvalidArgumentException('This IMEI is already sold');
            }

            if (! isset($next[$imei]) && $row->damage_id !== null) {
                throw new InvalidArgumentException('Cannot update: purchase stock has been used.');
            }
        }

        return $validated;
    }

    /**
     * @param  list<string>  $imeis
     */
    private function deleteRemovedDetailImeis(PurchaseDetail $detail, array $imeis): void
    {
        if ($imeis === []) {
            return;
        }

        $current = ProductImei::query()
            ->where('purchase_detail_id', $detail->id)
            ->lockForUpdate()
            ->get()
            ->keyBy('imei');
        $next = array_fill_keys($imeis, true);
        $removed = [];

        foreach ($current as $imei => $row) {
            if (isset($next[$imei])) {
                continue;
            }

            if ($row->is_sold) {
                throw new InvalidArgumentException('This IMEI is already sold');
            }

            if ($row->damage_id !== null) {
                throw new InvalidArgumentException('Cannot update: purchase stock has been used.');
            }

            $removed[] = $imei;
        }

        foreach (array_chunk($removed, ProductImei::MAX_PER_LINE) as $chunk) {
            ProductImei::query()
                ->where('purchase_detail_id', $detail->id)
                ->whereIn('imei', $chunk)
                ->where('is_sold', false)
                ->whereNull('damage_id')
                ->delete();
        }
    }

    /**
     * @param  list<string>  $imeis
     */
    private function insertAddedDetailImeis(PurchaseDetail $detail, array $imeis): void
    {
        if ($imeis === []) {
            return;
        }

        $current = ProductImei::query()
            ->where('purchase_detail_id', $detail->id)
            ->pluck('imei')
            ->all();
        $currentLookup = array_fill_keys($current, true);
        $added = [];

        foreach ($imeis as $imei) {
            if (! isset($currentLookup[$imei])) {
                $added[] = $imei;
            }
        }

        if ($added === []) {
            return;
        }

        if (static::shopHasAnyImei($added)) {
            throw new InvalidArgumentException('This IMEI already exists');
        }

        $tenantId = Auth::user()?->tenant_id;
        $now = now();
        $rows = [];

        foreach ($added as $imei) {
            $rows[] = [
                'product_id' => $detail->product_id,
                'imei' => $imei,
                'purchase_id' => $this->id,
                'purchase_detail_id' => $detail->id,
                'is_sold' => false,
                'order_id' => null,
                'order_detail_id' => null,
                'tenant_id' => $tenantId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        static::insertImeis($rows);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private static function insertImeis(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        try {
            foreach (array_chunk($rows, 100) as $chunk) {
                ProductImei::query()->insert($chunk);
            }
        } catch (UniqueConstraintViolationException) {
            throw new InvalidArgumentException('Some IMEI already exists');
        }
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'payable' => 'decimal:2',
            'paid' => 'decimal:2',
            'due' => 'decimal:2',
            'is_opening' => 'boolean',
        ];
    }
}
