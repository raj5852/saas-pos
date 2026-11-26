<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id',
    'purchased',
    'purchased_in_text',
    'sold',
    'sold_in_text',
    'damaged',
    'damaged_in_text',
    'returned',
    'returned_in_text',
    'available_stock',
    'available_stock_in_text',
    'sale_value',
    'purchase_value',
])]
class ProductInventory extends Model
{
    use BelongsToTenant;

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
            'sale_value' => 'decimal:2',
            'purchase_value' => 'decimal:2',
        ];
    }
}
