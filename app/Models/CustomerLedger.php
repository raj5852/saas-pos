<?php

namespace App\Models;

use App\Enums\CustomerLedgerType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'date',
    'customer_id',
    'type',
    'debit',
    'credit',
    'note',
    'ledgerable_type',
    'ledgerable_id',
])]
class CustomerLedger extends Model
{
    use BelongsToTenant;

    protected static function booted(): void
    {
        static::creating(function (CustomerLedger $ledger): void {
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
            'type' => CustomerLedgerType::class,
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
            'balance' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function ledgerable(): MorphTo
    {
        return $this->morphTo();
    }

    public function particulars(): string
    {
        $label = match ($this->type) {
            CustomerLedgerType::Opening => 'Opening balance',
            CustomerLedgerType::Sale => $this->saleParticulars(),
            CustomerLedgerType::Payment => 'Paid to customer',
            CustomerLedgerType::Receipt => 'Received from customer',
            CustomerLedgerType::Return => $this->returnParticulars(),
            CustomerLedgerType::Wallet => 'Customer wallet',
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
            ->where('customer_id', $this->customer_id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->value('balance') ?? 0), 2);

        if ($this->type === CustomerLedgerType::Wallet) {
            $this->balance = $previous;

            return;
        }

        $this->balance = round($previous + (float) $this->credit - (float) $this->debit, 2);
    }

    protected function saleParticulars(): string
    {
        $order = $this->ledgerable;

        if ($order instanceof Order) {
            return 'Sale #'.$order->invoice_no;
        }

        return 'Sale';
    }

    protected function returnParticulars(): string
    {
        $returnList = $this->ledgerable;

        if ($returnList instanceof ReturnList) {
            $invoice = $returnList->order?->invoice_no;

            if ($invoice !== null) {
                return 'Return #'.$invoice;
            }
        }

        return 'Return';
    }

    protected static function moneyLabel(float $amount): string
    {
        return money($amount);
    }
}
