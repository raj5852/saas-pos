<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_id',
    'product_id',
    'main_sub_qty',
    'qty_in_text',
    'price',
    'net_amount',
    'purchase_detail_allocations',
])]
class OrderDetail extends Model
{
    use BelongsToTenant;

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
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
            'main_sub_qty' => 'integer',
            'price' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'purchase_detail_allocations' => 'array',
        ];
    }
}
