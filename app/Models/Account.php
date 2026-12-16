<?php

namespace App\Models;

use App\Enums\CustomerLedgerType;
use App\Enums\SupplierLedgerType;
use App\Enums\TransitionType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

#[Fillable([
    'name',
    'opening_balance',
    'is_enabled',
])]
class Account extends Model
{
    use BelongsToTenant;

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'current_balance' => 'decimal:2',
            'is_enabled' => 'boolean',
        ];
    }

    #[Scope]
    protected function enabled(Builder $query): void
    {
        $query->where('is_enabled', true);
    }

    /**
     * @return array<int|string, string>
     */
    public static function selectableOptions(): array
    {
        return static::query()
            ->enabled()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public static function requireEnabled(int $id, string $message): self
    {
        $account = static::query()->enabled()->whereKey($id)->first();

        if ($account === null) {
            throw new InvalidArgumentException($message);
        }

        return $account;
    }

    public function disable(): void
    {
        $anotherEnabled = static::query()
            ->enabled()
            ->whereKeyNot($this->getKey())
            ->exists();

        if (! $anotherEnabled) {
            throw new InvalidArgumentException('At least one account must stay enabled.');
        }

        $this->update(['is_enabled' => false]);
    }

    public function enable(): void
    {
        $this->update(['is_enabled' => true]);
    }

    /**
     * @return HasMany<Transition, $this>
     */
    public function transitions(): HasMany
    {
        return $this->hasMany(Transition::class);
    }

    public function recordOpeningBalanceTransition(): void
    {
        $amount = (float) $this->opening_balance;

        if ($amount <= 0) {
            return;
        }

        $this->createTransition(
            type: TransitionType::OpeningBalance,
            amount: $amount,
            note: null,
        );
    }

    public function receiveFunds(float $amount, ?string $note, Owner $owner): void
    {
        DB::transaction(function () use ($amount, $note, $owner): void {
            $this->createTransition(
                type: TransitionType::Received,
                amount: $amount,
                note: $note,
                transitionable: $owner,
            );

            $this->increment('current_balance', $amount);

            $owner->increment('invested', $amount);
        });
    }

    public function withdrawFunds(float $amount, ?string $note, Owner $owner): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }

        if (! $this->hasSufficientBalance($amount)) {
            throw new InvalidArgumentException('Insufficient balance.');
        }

        DB::transaction(function () use ($amount, $note, $owner): void {
            $this->createTransition(
                type: TransitionType::Spent,
                amount: $amount,
                note: $note,
                transitionable: $owner,
            );

            $this->decrement('current_balance', $amount);

            $owner->increment('withdrawn', $amount);
        });
    }

    public function settleCustomerWallet(Customer $customer, string $paymentType, float $amount, ?string $note = null): void
    {
        $signedAmount = Customer::walletBalanceFromPayment($paymentType, $amount);

        if ($paymentType !== 'received' || $signedAmount <= 0) {
            $this->settlePartyWallet(
                $customer,
                $signedAmount,
                $note,
                $this->customerWalletLedger($customer, $signedAmount),
            );

            return;
        }

        $note = blank($note) ? null : $note;

        DB::transaction(function () use ($customer, $signedAmount, $note): void {
            $remaining = round($signedAmount, 2);

            $orders = $customer->orders()
                ->where('due', '>', 0)
                ->orderBy('date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($orders as $order) {
                if ($remaining <= 0) {
                    break;
                }

                $slice = round(min($remaining, round((float) $order->due, 2)), 2);

                if ($slice <= 0) {
                    continue;
                }

                $order->payDue(
                    [['account_id' => $this->id, 'amount' => $slice]],
                    0,
                    now()->toDateString(),
                    $note,
                );

                $remaining = round($remaining - $slice, 2);
            }

            if ($remaining <= 0) {
                return;
            }

            $customer->refresh();

            $this->settlePartyWallet(
                $customer,
                $remaining,
                $note,
                $this->customerWalletLedger($customer, $remaining),
            );
        });
    }

    private function customerWalletLedger(Customer $customer, float $signedAmount): callable
    {
        return function (Transition $transition) use ($customer, $signedAmount): void {
            $amount = abs($signedAmount);

            $customer->ledgers()->create([
                'date' => $transition->date,
                'type' => $signedAmount > 0 ? CustomerLedgerType::Receipt : CustomerLedgerType::Payment,
                'debit' => $signedAmount > 0 ? $amount : 0,
                'credit' => $signedAmount < 0 ? $amount : 0,
                'note' => $transition->note,
                'ledgerable_type' => $transition->getMorphClass(),
                'ledgerable_id' => $transition->id,
            ]);
        };
    }

    public function settleSupplierWallet(Supplier $supplier, string $paymentType, float $amount, ?string $note = null): void
    {
        $signedAmount = Supplier::walletBalanceFromPayment($paymentType, $amount);

        if ($paymentType !== 'pay' || $signedAmount >= 0) {
            $this->settlePartyWallet(
                $supplier,
                $signedAmount,
                $note,
                $this->supplierWalletLedger($supplier, $signedAmount),
            );

            return;
        }

        $note = blank($note) ? null : $note;

        DB::transaction(function () use ($supplier, $signedAmount, $note): void {
            $remaining = round(abs($signedAmount), 2);

            $purchases = $supplier->purchases()
                ->where('due', '>', 0)
                ->orderBy('date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($purchases as $purchase) {
                if ($remaining <= 0) {
                    break;
                }

                $slice = round(min($remaining, round((float) $purchase->due, 2)), 2);

                if ($slice <= 0) {
                    continue;
                }

                $purchase->payDue(
                    [['account_id' => $this->id, 'amount' => $slice]],
                    0,
                    now()->toDateString(),
                    $note,
                );

                $remaining = round($remaining - $slice, 2);
            }

            if ($remaining <= 0) {
                return;
            }

            $supplier->refresh();

            $this->settlePartyWallet(
                $supplier,
                -$remaining,
                $note,
                $this->supplierWalletLedger($supplier, -$remaining),
            );
        });
    }

    private function supplierWalletLedger(Supplier $supplier, float $signedAmount): callable
    {
        return function (Transition $transition) use ($supplier, $signedAmount): void {
            $amount = abs($signedAmount);

            $supplier->ledgers()->create([
                'date' => $transition->date,
                'type' => $signedAmount > 0 ? SupplierLedgerType::Receipt : SupplierLedgerType::Payment,
                'debit' => $signedAmount < 0 ? $amount : 0,
                'credit' => $signedAmount > 0 ? $amount : 0,
                'note' => $transition->note,
                'ledgerable_type' => $transition->getMorphClass(),
                'ledgerable_id' => $transition->id,
            ]);
        };
    }

    protected function settlePartyWallet(Customer|Supplier $party, float $signedAmount, ?string $note, ?callable $afterTransition = null): void
    {
        if ($signedAmount === 0.0) {
            return;
        }

        $note = blank($note) ? null : $note;

        DB::transaction(function () use ($party, $signedAmount, $note, $afterTransition): void {
            $party->update([
                'wallet_balance' => round((float) $party->wallet_balance - $signedAmount, 2),
            ]);

            $absoluteAmount = abs($signedAmount);

            $transition = $this->createTransition(
                type: $signedAmount > 0 ? TransitionType::Received : TransitionType::Spent,
                amount: $absoluteAmount,
                note: $note,
                transitionable: $party,
            );

            if ($signedAmount > 0) {
                $this->increment('current_balance', $absoluteAmount);
            } else {
                $this->decrement('current_balance', $absoluteAmount);
            }

            if ($afterTransition !== null) {
                $afterTransition($transition);
            }
        });
    }

    public function transferFundsTo(Account $destination, float $amount, ?string $note): void
    {
        DB::transaction(function () use ($destination, $amount, $note): void {
            $this->createTransition(
                type: TransitionType::Spent,
                amount: $amount,
                note: $note,
            );

            $destination->createTransition(
                type: TransitionType::Received,
                amount: $amount,
                note: $note,
            );

            $this->decrement('current_balance', $amount);
            $destination->increment('current_balance', $amount);
        });
    }

    public function hasSufficientBalance(float $amount): bool
    {
        return (float) $this->current_balance >= $amount;
    }

    protected static function booted(): void
    {
        static::creating(function (Account $account): void {
            if ((float) ($account->opening_balance ?? 0) < 0) {
                throw new InvalidArgumentException('Opening balance cannot be negative.');
            }

            if ($account->is_enabled === null) {
                $account->is_enabled = true;
            }

            if ($account->current_balance === null) {
                $account->current_balance = $account->opening_balance ?: 0;
            }

            if (blank($account->uuid)) {
                $account->uuid = (string) Str::uuid();
            }
        });

        static::created(function (Account $account): void {
            $account->recordOpeningBalanceTransition();
        });
    }

    public function receiveOnSale(Order $order, float $amount, ?string $note, string $date): Transition
    {
        $account = $this->newQuery()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

        $transition = $account->createTransition(
            type: TransitionType::Received,
            amount: $amount,
            note: $note,
            transitionable: $order,
            date: $date,
        );

        $account->increment('current_balance', $amount);

        return $transition;
    }

    public function refundOnReturn(ReturnList $returnList, float $amount, string $date): Transition
    {
        $this->refreshForUpdate();

        $transition = $this->createTransition(
            type: TransitionType::Spent,
            amount: $amount,
            note: null,
            transitionable: $returnList,
            date: $date,
        );

        $this->decrement('current_balance', $amount);

        return $transition;
    }

    public function spendOnSale(Order $order, float $amount, ?string $note, string $date): Transition
    {
        $this->refreshForUpdate();

        $transition = $this->createTransition(
            type: TransitionType::Spent,
            amount: $amount,
            note: $note,
            transitionable: $order,
            date: $date,
        );

        $this->decrement('current_balance', $amount);

        return $transition;
    }

    public function receiveOnPurchase(Purchase $purchase, float $amount, ?string $note, string $date): Transition
    {
        $account = $this->newQuery()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

        $transition = $account->createTransition(
            type: TransitionType::Received,
            amount: $amount,
            note: $note,
            transitionable: $purchase,
            date: $date,
        );

        $account->increment('current_balance', $amount);

        return $transition;
    }

    public function spendOnPurchase(Purchase $purchase, float $amount, ?string $note, string $date): Transition
    {
        $this->refreshForUpdate();

        $transition = $this->createTransition(
            type: TransitionType::Spent,
            amount: $amount,
            note: $note,
            transitionable: $purchase,
            date: $date,
        );

        $this->decrement('current_balance', $amount);

        return $transition;
    }

    public function spendOnExpense(Expense $expense, float $amount, ?string $note, string $date): Transition
    {
        $account = $this->newQuery()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

        $transition = $account->createTransition(
            type: TransitionType::Spent,
            amount: $amount,
            note: $note,
            transitionable: $expense,
            date: $date,
        );

        $account->decrement('current_balance', $amount);

        return $transition;
    }

    protected function createTransition(
        TransitionType $type,
        float $amount,
        ?string $note,
        ?Model $transitionable = null,
        ?string $date = null,
    ): Transition {
        $transition = $this->transitions()->make([
            'date' => $date ?? now()->toDateString(),
            'amount' => $amount,
            'type' => $type,
            'note' => $note,
        ]);

        if ($transitionable !== null) {
            $transition->transitionable()->associate($transitionable);
        }

        $transition->save();

        return $transition;
    }
}
