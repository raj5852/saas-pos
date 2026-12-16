<?php

namespace App\Models;

use App\Enums\SupplierLedgerType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

#[Fillable([
    'name',
    'email',
    'phone',
    'address',
    'note',
    'wallet_balance',
    'is_default',
])]
class Supplier extends Model
{
    use BelongsToTenant;

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function booted(): void
    {
        static::creating(function (Supplier $supplier): void {
            if (blank($supplier->uuid)) {
                $supplier->uuid = get_uuid();
            }
        });
    }

    public static function walletBalance(float $moneyIn, float $moneyOut): float
    {
        return round($moneyIn - $moneyOut, 2);
    }

    /**
     * @return array{payment_type: string, amount: float}
     */
    public function walletPaymentForm(): array
    {
        $balance = round((float) $this->wallet_balance, 2);

        return [
            'payment_type' => $balance < 0 ? 'pay' : 'received',
            'amount' => 0.0,
        ];
    }

    public function applyWalletPayment(string $paymentType, float $amount): float
    {
        return round((float) $this->wallet_balance - self::walletBalanceFromPayment($paymentType, $amount), 2);
    }

    public static function walletBalanceFromPayment(string $paymentType, float $amount): float
    {
        if (! in_array($paymentType, ['received', 'pay'], true)) {
            throw new InvalidArgumentException("Unsupported wallet payment type [{$paymentType}].");
        }

        $amount = round(max($amount, 0), 2);

        return $paymentType === 'pay' ? -$amount : $amount;
    }

    public function openingWalletLabel(): string
    {
        $balance = round((float) $this->wallet_balance, 2);

        if ($balance === 0.0) {
            return '—';
        }

        $kind = $balance < 0 ? 'বাকি' : 'অগ্রিম';

        return $kind.' '.money($balance);
    }

    public function openingWalletColor(): string
    {
        $balance = round((float) $this->wallet_balance, 2);

        return match (true) {
            $balance < 0 => 'danger',
            $balance > 0 => 'success',
            default => 'gray',
        };
    }

    /**
     * @return HasMany<Purchase, $this>
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function purchasePayable(): float
    {
        return $this->summedPurchases('purchase_payable', 'payable');
    }

    public function purchasePaid(): float
    {
        return $this->summedPurchases('purchase_paid', 'paid');
    }

    public function purchaseDue(): float
    {
        return $this->summedPurchases('purchase_due', 'due');
    }

    public function directDue(): float
    {
        return round(max(0, -1 * (float) $this->wallet_balance), 2);
    }

    public function totalDue(): float
    {
        $baki = max(0, -1 * (float) $this->wallet_balance);

        return round($this->purchaseDue() + $baki, 2);
    }

    /**
     * Sum Total Due for a suppliers-list summary query that already selects `purchase_due`.
     */
    public static function sumListedTotalDue(QueryBuilder $listed): float
    {
        return round((float) $listed->sum(DB::raw(
            'COALESCE(purchase_due, 0) + CASE WHEN wallet_balance < 0 THEN -wallet_balance ELSE 0 END',
        )), 2);
    }

    public function totalDueLabel(): string
    {
        $total = $this->totalDue();

        if ($total === 0.0) {
            return '—';
        }

        $kind = $total > 0 ? 'বাকি' : 'অগ্রিম';

        return $kind.' '.money($total);
    }

    public function totalDueColor(): string
    {
        return match (true) {
            $this->totalDue() > 0 => 'danger',
            $this->totalDue() < 0 => 'success',
            default => 'gray',
        };
    }

    /**
     * @return HasMany<SupplierLedger, $this>
     */
    public function ledgers(): HasMany
    {
        return $this->hasMany(SupplierLedger::class);
    }

    /**
     * @return MorphMany<Transition, $this>
     */
    public function transitions(): MorphMany
    {
        return $this->morphMany(Transition::class, 'transitionable');
    }

    public function deleteRefusal(): ?string
    {
        if ($this->is_default) {
            return 'Cannot delete: the default supplier cannot be deleted.';
        }

        if ($this->ledgers()->exists()) {
            return 'Cannot delete: this supplier has a money record.';
        }

        return null;
    }

    private function summedPurchases(string $attribute, string $column): float
    {
        if (array_key_exists($attribute, $this->attributes)) {
            return round((float) $this->attributes[$attribute], 2);
        }

        return round((float) $this->purchases()->sum($column), 2);
    }

    public function recordOpeningLedger(): void
    {
        $balance = round((float) $this->wallet_balance, 2);

        if ($balance === 0.0) {
            return;
        }

        $ledger = $this->ledgers()->make([
            'date' => now()->toDateString(),
            'type' => SupplierLedgerType::Opening,
            'debit' => $balance > 0 ? $balance : 0,
            'credit' => $balance < 0 ? abs($balance) : 0,
        ]);
        $ledger->assignRunningBalance();
        $ledger->save();
    }

    #[Scope]
    protected function default(Builder $query): void
    {
        $query->where('is_default', true);
    }

    /**
     * @param  Builder<Supplier>  $query
     */
    #[Scope]
    protected function excludingDefault(Builder $query): void
    {
        $query->where('is_default', false);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'wallet_balance' => 'decimal:2',
            'is_default' => 'boolean',
        ];
    }
}
