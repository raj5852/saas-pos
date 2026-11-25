<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name',
    'email',
    'address',
    'note',
    'opening_receivable',
    'opening_payable',
    'is_default',
])]
class Supplier extends Model
{
    use BelongsToTenant;

    #[Scope]
    protected function default(Builder $query): void
    {
        $query->where('is_default', true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_receivable' => 'decimal:2',
            'opening_payable' => 'decimal:2',
            'is_default' => 'boolean',
        ];
    }
}
