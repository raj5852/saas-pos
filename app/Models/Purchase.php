<?php

namespace App\Models;

use App\Enums\SupplierLedgerType;
use App\Enums\TransitionType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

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

    public static function nextBillNo(): int
    {
        return ((int) static::query()->max('bill_no')) + 1;
    }

    /**
     * @param  array<int, array{
     *     product_id: int,
     *     quantity_in_sub_units: int,
     *     qty_in_text: string,
     *     purchase_rate: float,
     *     net_purchase_rate: float,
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

            if ($lines === [] || $payable <= 0) {
                throw new InvalidArgumentException('Please select product first');
            }

            if ($walletPaid > $advance) {
                throw new InvalidArgumentException('Supplier wallet payment cannot exceed the advance');
            }

            if (round($cashPaid + $walletPaid, 2) > $payable) {
                throw new InvalidArgumentException('Pay amount cannot exceed total payable');
            }

            $purchase = static::query()->create([
                'date' => $date,
                'supplier_id' => $supplier->id,
                'bill_no' => static::nextBillNo(),
                'payable' => $payable,
                'paid' => round($cashPaid + $walletPaid, 2),
                'due' => round($payable - $cashPaid - $walletPaid, 2),
                'is_opening' => false,
            ]);

            foreach ($lines as $line) {
                PurchaseDetail::query()->create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $line['product_id'],
                    'quantity_in_sub_units' => $line['quantity_in_sub_units'],
                    'qty_in_text' => $line['qty_in_text'],
                    'purchase_rate' => $line['purchase_rate'],
                    'net_purchase_rate' => $line['net_purchase_rate'],
                ]);

                $product = Product::query()->findOrFail($line['product_id']);
                $product->addPurchasedStock((int) $line['quantity_in_sub_units']);
            }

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

                $account = Account::query()->findOrFail($payment['account_id']);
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
                $account = Account::query()->findOrFail($accountId);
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

            $walletUsed = round((float) $supplier->ledgers()
                ->where('type', SupplierLedgerType::Wallet)
                ->where('ledgerable_type', $this->getMorphClass())
                ->where('ledgerable_id', $this->id)
                ->sum('debit'), 2);

            if ($walletUsed > 0) {
                $supplier->update([
                    'wallet_balance' => round((float) $supplier->wallet_balance + $walletUsed, 2),
                ]);

                $supplier->ledgers()->create([
                    'date' => $voidDate,
                    'type' => SupplierLedgerType::Wallet,
                    'debit' => 0,
                    'credit' => 0,
                    'note' => $voidNote.' — wallet '.money($walletUsed).' restored for '.$billLabel,
                    'ledgerable_type' => $this->getMorphClass(),
                    'ledgerable_id' => $this->id,
                ]);
            }

            $this->delete();
        });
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
