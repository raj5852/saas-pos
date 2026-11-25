<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
