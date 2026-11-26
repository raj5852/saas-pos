<?php

namespace App\Models;

use App\Enums\TransitionType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'opening_balance',
])]
class Account extends Model
{
    use BelongsToTenant;

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'current_balance' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<Transition, $this>
     */
    public function transitions(): HasMany
    {
        return $this->hasMany(Transition::class);
    }

    public function recordOpeningBalanceTransition(): void
    {
        $amount = (float) $this->opening_balance;

        if ($amount <= 0) {
            return;
        }

        $this->createTransition(
            type: TransitionType::OpeningBalance,
            amount: $amount,
            note: null,
        );
    }

    public function receiveFunds(float $amount, ?string $note, Owner $owner): void
    {
        DB::transaction(function () use ($amount, $note, $owner): void {
            $this->createTransition(
                type: TransitionType::Received,
                amount: $amount,
                note: $note,
                transitionable: $owner,
            );

            $this->increment('current_balance', $amount);

            $owner->increment('invested', $amount);
        });
    }

    public function withdrawFunds(float $amount, ?string $note, Owner $owner): void
    {
        DB::transaction(function () use ($amount, $note, $owner): void {
            $this->createTransition(
                type: TransitionType::Spent,
                amount: $amount,
                note: $note,
                transitionable: $owner,
            );

            $this->decrement('current_balance', $amount);

            $owner->increment('withdrawn', $amount);
        });
    }

    public function transferFundsTo(Account $destination, float $amount, ?string $note): void
    {
        DB::transaction(function () use ($destination, $amount, $note): void {
            $this->createTransition(
                type: TransitionType::Spent,
                amount: $amount,
                note: $note,
            );

            $destination->createTransition(
                type: TransitionType::Received,
                amount: $amount,
                note: $note,
            );

            $this->decrement('current_balance', $amount);
            $destination->increment('current_balance', $amount);
        });
    }

    public function hasSufficientBalance(float $amount): bool
    {
        return (float) $this->current_balance >= $amount;
    }

    protected static function booted(): void
    {
        static::creating(function (Account $account): void {
            if ($account->current_balance === null) {
                $account->current_balance = $account->opening_balance ?: 0;
            }

            if (blank($account->uuid)) {
                $account->uuid = (string) Str::uuid();
            }
        });

        static::created(function (Account $account): void {
            $account->recordOpeningBalanceTransition();
        });
    }

    protected function createTransition(
        TransitionType $type,
        float $amount,
        ?string $note,
        ?Model $transitionable = null,
    ): Transition {
        $transition = $this->transitions()->make([
            'date' => now()->toDateString(),
            'amount' => $amount,
            'type' => $type,
            'note' => $note,
        ]);

        if ($transitionable !== null) {
            $transition->transitionable()->associate($transitionable);
        }

        $transition->save();

        return $transition;
    }
}
