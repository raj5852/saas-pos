<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\PurgesPublicUpload;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'logo',
    'descriptin',
])]
class Brand extends Model
{
    use BelongsToTenant;
    use PurgesPublicUpload;

    /**
     * @return list<string>
     */
    protected static function publicUploadDiskColumns(): array
    {
        return ['logo'];
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function deleteRefusal(): ?string
    {
        if ($this->products()->exists()) {
            return 'Cannot delete: this brand is used on a product.';
        }

        return null;
    }
}
