<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id',
    'main_unit_qty',
    'sub_unit_qty',
    'main_sub_qty',
    'main_sub_qty_in_text',
    'date',
    'note',
    'purchase_detail_allocations',
])]
class Damage extends Model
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
            'date' => 'date',
            'purchase_detail_allocations' => 'array',
        ];
    }
}
