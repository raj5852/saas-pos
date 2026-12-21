<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    public function deleteRefusal(): ?string
    {
        if ($this->is_default) {
            return 'Cannot delete: the default unit cannot be deleted.';
        }

        if ($this->isUsedOnProduct()) {
            return 'Cannot delete: this unit is used on a product.';
        }

        return null;
    }

    public function isUsedOnProduct(): bool
    {
        return Product::query()
            ->where(function ($query): void {
                $query->where('unit_id', $this->id)
                    ->orWhere('sub_unit', $this->id);
            })
            ->exists();
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function relatedUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'related_to_unit');
    }

    /**
     * @return HasMany<Unit, $this>
     */
    public function subunits(): HasMany
    {
        return $this->hasMany(Unit::class, 'related_to_unit');
    }

    public static function defaultUnitId(): ?int
    {
        $id = static::query()->where('is_default', true)->value('id');

        return $id === null ? null : (int) $id;
    }

    public static function unitName(int|string|null $unitId): ?string
    {
        if (blank($unitId)) {
            return null;
        }

        static $cache = [];

        $key = (string) $unitId;

        if (! array_key_exists($key, $cache)) {
            $cache[$key] = static::query()->whereKey($unitId)->value('unit_name');
        }

        return $cache[$key];
    }

    /**
     * @return array<int|string, string>
     */
    public static function subunitOptions(int|string|null $mainUnitId): array
    {
        if (blank($mainUnitId)) {
            return [];
        }

        static $optionsCache = [];

        $cacheKey = (string) $mainUnitId;

        if (array_key_exists($cacheKey, $optionsCache)) {
            return $optionsCache[$cacheKey];
        }

        $main = Unit::query()->find($mainUnitId);
        if ($main === null || blank($main->related_to_unit)) {
            return $optionsCache[$cacheKey] = [];
        }

        return $optionsCache[$cacheKey] = static::query()
            ->whereKey($main->related_to_unit)
            ->orderBy('unit_name')
            ->pluck('unit_name', 'id')
            ->all();
    }

    public static function formatSubunitPreview(
        ?string $unitName,
        ?string $relatedUnitName,
        ?string $operator,
        int|string|float|null $relatedByValue,
    ): ?string {
        if (
            blank($unitName)
            || blank($relatedUnitName)
            || $operator !== '*'
            || blank($relatedByValue)
        ) {
            return null;
        }

        return "1 {$unitName} = 1 {$relatedUnitName} {$operator} {$relatedByValue}";
    }

    public function subunitResult(): ?string
    {
        return static::formatSubunitPreview(
            $this->unit_name,
            $this->relatedUnit?->unit_name,
            $this->operator,
            $this->related_by_value,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }
}
