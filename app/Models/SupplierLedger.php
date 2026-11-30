<?php

namespace App\Models;

use App\Enums\SupplierLedgerType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'date',
    'supplier_id',
    'type',
    'debit',
    'credit',
    'note',
    'ledgerable_type',
    'ledgerable_id',
])]
class SupplierLedger extends Model
{
    use BelongsToTenant;

    protected static function booted(): void
    {
        static::creating(function (SupplierLedger $ledger): void {
            $ledger->assignRunningBalance();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'type' => SupplierLedgerType::class,
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
            'balance' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function ledgerable(): MorphTo
    {
        return $this->morphTo();
    }

    public function particulars(): string
    {
        $label = match ($this->type) {
            SupplierLedgerType::Opening => 'Opening balance',
            SupplierLedgerType::Purchase => $this->purchaseParticulars(),
            SupplierLedgerType::Payment => 'Paid to supplier',
            SupplierLedgerType::Receipt => 'Received from supplier',
            SupplierLedgerType::Wallet => 'Supplier wallet',
        };

        if (filled($this->note)) {
            return $label.' — '.$this->note;
        }

        return $label;
    }

    public function debitLabel(): string
    {
        return self::moneyLabel((float) $this->debit);
    }

    public function creditLabel(): string
    {
        return self::moneyLabel((float) $this->credit);
    }

    public function balanceLabel(): string
    {
        $balance = round((float) $this->balance, 2);

        if ($balance === 0.0) {
            return '—';
        }

        $kind = $balance > 0 ? 'বাকি' : 'অগ্রিম';

        return $kind.' '.money($balance);
    }

    public function balanceColor(): string
    {
        $balance = round((float) $this->balance, 2);

        return match (true) {
            $balance > 0 => 'danger',
            $balance < 0 => 'success',
            default => 'gray',
        };
    }

    public function assignRunningBalance(): void
    {
        $previous = round((float) (static::query()
            ->where('supplier_id', $this->supplier_id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->value('balance') ?? 0), 2);

        if ($this->type === SupplierLedgerType::Wallet) {
            $this->balance = $previous;

            return;
        }

        $this->balance = round($previous + (float) $this->credit - (float) $this->debit, 2);
    }

    protected function purchaseParticulars(): string
    {
        $purchase = $this->ledgerable;

        if ($purchase instanceof Purchase) {
            return 'Purchase #'.$purchase->bill_no;
        }

        return 'Purchase';
    }

    protected static function moneyLabel(float $amount): string
    {
        return money($amount);
    }
}
