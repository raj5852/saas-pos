<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'purchase_id',
    'product_id',
    'quantity_in_sub_units',
    'qty_in_text',
    'purchase_rate',
    'net_purchase_rate',
])]
class PurchaseDetail extends Model
{
    use BelongsToTenant;

    /**
     * @return BelongsTo<Purchase, $this>
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity_in_sub_units' => 'integer',
            'purchase_rate' => 'decimal:2',
            'net_purchase_rate' => 'decimal:2',
        ];
    }
}
