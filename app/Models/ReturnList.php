<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_id',
    'customer_id',
    'sale_date',
    'discount',
    'total',
    'cash_refunded',
    'wallet_amount',
])]
class ReturnList extends Model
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
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return HasMany<ReturnListProduct, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(ReturnListProduct::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'cash_refunded' => 'decimal:2',
            'wallet_amount' => 'decimal:2',
        ];
    }
}
