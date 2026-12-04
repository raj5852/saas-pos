<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class ExpenseCategory extends Model
{
    use BelongsToTenant;

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function deleteRefusal(): ?string
    {
        if ($this->expenses()->exists()) {
            return 'Cannot delete: this expense category is used on an expense.';
        }

        return null;
    }
}
