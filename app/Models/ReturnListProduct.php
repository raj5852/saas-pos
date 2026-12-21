<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id',
    'return_list_id',
    'order_detail_id',
    'main_sub_unit',
    'total_in_text',
    'amount',
    'purchase_detail_allocations',
    'imeis',
])]
class ReturnListProduct extends Model
{
    use BelongsToTenant;

    /**
     * @return BelongsTo<ReturnList, $this>
     */
    public function returnList(): BelongsTo
    {
        return $this->belongsTo(ReturnList::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<OrderDetail, $this>
     */
    public function orderDetail(): BelongsTo
    {
        return $this->belongsTo(OrderDetail::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'main_sub_unit' => 'integer',
            'amount' => 'decimal:2',
            'purchase_detail_allocations' => 'array',
            'imeis' => 'array',
        ];
    }
}
