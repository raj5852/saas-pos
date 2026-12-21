<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'purchase_id',
    'product_id',
    'quantity_in_sub_units',
    'qty_in_text',
    'purchase_rate',
    'net_purchase_rate',
    'damage_main_sub_qty',
    'sold_main_sub_qty',
    'available_main_sub_qty',
])]
class PurchaseDetail extends Model
{
    use BelongsToTenant;

    protected static function booted(): void
    {
        static::creating(function (PurchaseDetail $detail): void {
            $detail->available_main_sub_qty = (int) $detail->quantity_in_sub_units;
        });
    }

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
     * @return HasMany<ProductImei, $this>
     */
    public function imeis(): HasMany
    {
        return $this->hasMany(ProductImei::class);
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
            'damage_main_sub_qty' => 'integer',
            'sold_main_sub_qty' => 'integer',
            'available_main_sub_qty' => 'integer',
        ];
    }
}
