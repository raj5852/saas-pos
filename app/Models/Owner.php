<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'name',
    'mobile',
    'address',
    'invested',
    'withdrawn',
])]
class Owner extends Model
{
    use BelongsToTenant;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invested' => 'decimal:2',
            'withdrawn' => 'decimal:2',
        ];
    }

    /**
     * @return MorphMany<Transition, $this>
     */
    public function transitions(): MorphMany
    {
        return $this->morphMany(Transition::class, 'transitionable');
    }

    public function canDelete(): bool
    {
        return round((float) $this->invested, 2) === 0.0
            && round((float) $this->withdrawn, 2) === 0.0;
    }
}
