<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'product_id',
    'main_unit_qty',
    'sub_unit_qty',
    'main_sub_qty',
    'main_sub_qty_in_text',
    'date',
    'note',
    'purchase_detail_allocations',
    'imeis',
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
     * @return HasMany<ProductImei, $this>
     */
    public function productImeis(): HasMany
    {
        return $this->hasMany(ProductImei::class)->orderBy('imei');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'purchase_detail_allocations' => 'array',
            'imeis' => 'array',
        ];
    }
}
