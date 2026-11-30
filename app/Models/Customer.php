<?php

namespace App\Models;

use App\Enums\CustomerLedgerType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

#[Fillable([
    'name',
    'email',
    'address',
    'note',
    'wallet_balance',
    'is_default',
])]
class Customer extends Model
{
    use BelongsToTenant;

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function booted(): void
    {
        static::creating(function (Customer $customer): void {
            if (blank($customer->uuid)) {
                $customer->uuid = get_uuid();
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

        $kind = $balance > 0 ? 'বাকি' : 'অগ্রিম';

        return $kind.' '.money($balance);
    }

    public function openingWalletColor(): string
    {
        $balance = round((float) $this->wallet_balance, 2);

        return match (true) {
            $balance > 0 => 'danger',
            $balance < 0 => 'success',
            default => 'gray',
        };
    }

    /**
     * @return HasMany<CustomerLedger, $this>
     */
    public function ledgers(): HasMany
    {
        return $this->hasMany(CustomerLedger::class);
    }

    public function recordOpeningLedger(): void
    {
        $balance = round((float) $this->wallet_balance, 2);

        if ($balance === 0.0) {
            return;
        }

        $ledger = $this->ledgers()->make([
            'date' => now()->toDateString(),
            'type' => CustomerLedgerType::Opening,
            'debit' => $balance < 0 ? abs($balance) : 0,
            'credit' => $balance > 0 ? $balance : 0,
        ]);
        $ledger->assignRunningBalance();
        $ledger->save();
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
