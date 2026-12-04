<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\PurgesPublicUpload;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'image',
])]
class Category extends Model
{
    use BelongsToTenant;
    use PurgesPublicUpload;

    /**
     * @return list<string>
     */
    protected static function publicUploadDiskColumns(): array
    {
        return ['image'];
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
            return 'Cannot delete: this category is used on a product.';
        }

        return null;
    }
}
