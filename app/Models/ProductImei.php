<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id',
    'imei',
    'purchase_id',
    'purchase_detail_id',
    'is_sold',
    'order_id',
    'order_detail_id',
    'damage_id',
])]
class ProductImei extends Model
{
    public const MAX_LENGTH = 20;

    public const MAX_PER_LINE = 500;

    use BelongsToTenant;

    protected static function booted(): void
    {
        static::creating(function (ProductImei $imei): void {
            $imei->is_sold ??= false;
        });
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Purchase, $this>
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    /**
     * @return BelongsTo<PurchaseDetail, $this>
     */
    public function purchaseDetail(): BelongsTo
    {
        return $this->belongsTo(PurchaseDetail::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<OrderDetail, $this>
     */
    public function orderDetail(): BelongsTo
    {
        return $this->belongsTo(OrderDetail::class);
    }

    /**
     * @return BelongsTo<Damage, $this>
     */
    public function damage(): BelongsTo
    {
        return $this->belongsTo(Damage::class);
    }

    /**
     * @param  Builder<ProductImei>  $query
     * @return Builder<ProductImei>
     */
    #[Scope]
    protected function unsold(Builder $query): Builder
    {
        return $query->where('is_sold', false)->whereNull('damage_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_sold' => 'boolean',
        ];
    }
}
