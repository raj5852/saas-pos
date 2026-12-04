<?php

namespace App\Models;

use App\Enums\TransitionType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

#[Fillable([
    'expense_name',
    'expense_amount',
    'expense_date',
    'expense_category_id',
    'account_id',
    'expense_note',
])]
class Expense extends Model
{
    use BelongsToTenant;

    /**
     * @param  array<string, mixed>  $data
     */
    public static function record(array $data): self
    {
        return DB::transaction(function () use ($data): self {
            $amount = round((float) ($data['expense_amount'] ?? 0), 2);
            $date = self::parseExpenseDate($data['expense_date'] ?? null);
            $account = Account::requireEnabled(
                (int) ($data['account_id'] ?? 0),
                'Please select a transaction account',
            );

            self::guardAmount($amount);

            if (! $account->fresh()->hasSufficientBalance($amount)) {
                throw new InvalidArgumentException('Insufficient balance');
            }

            $expense = static::query()->create([
                'expense_name' => trim((string) ($data['expense_name'] ?? '')),
                'expense_amount' => $amount,
                'expense_date' => $date,
                'expense_category_id' => (int) $data['expense_category_id'],
                'account_id' => $account->id,
                'expense_note' => filled($data['expense_note'] ?? null)
                    ? trim((string) $data['expense_note'])
                    : null,
            ]);

            $account->spendOnExpense(
                $expense,
                $amount,
                self::transitionNote($expense->expense_name, $expense->expense_note),
                $date,
            );

            return $expense;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function revise(array $data): self
    {
        return DB::transaction(function () use ($data): self {
            $this->reverseSpentTransition();

            $amount = round((float) ($data['expense_amount'] ?? 0), 2);
            $date = self::parseExpenseDate($data['expense_date'] ?? null);
            $account = Account::requireEnabled(
                (int) ($data['account_id'] ?? 0),
                'Please select a transaction account',
            );

            self::guardAmount($amount);

            if (! $account->fresh()->hasSufficientBalance($amount)) {
                throw new InvalidArgumentException('Insufficient balance');
            }

            $this->update([
                'expense_name' => trim((string) ($data['expense_name'] ?? '')),
                'expense_amount' => $amount,
                'expense_date' => $date,
                'expense_category_id' => (int) $data['expense_category_id'],
                'account_id' => $account->id,
                'expense_note' => filled($data['expense_note'] ?? null)
                    ? trim((string) $data['expense_note'])
                    : null,
            ]);

            $account->spendOnExpense(
                $this,
                $amount,
                self::transitionNote($this->expense_name, $this->expense_note),
                $date,
            );

            return $this->fresh();
        });
    }

    public function void(): void
    {
        DB::transaction(function (): void {
            $this->reverseSpentTransition();
            $this->delete();
        });
    }

    /**
     * @return BelongsTo<ExpenseCategory, $this>
     */
    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * @return MorphMany<Transition, $this>
     */
    public function transitions(): MorphMany
    {
        return $this->morphMany(Transition::class, 'transitionable');
    }

    protected static function guardAmount(float $amount): void
    {
        if (! is_finite($amount) || $amount < 0.01 || $amount > 9999999999.99) {
            throw new InvalidArgumentException('Enter a valid amount');
        }
    }

    protected static function parseExpenseDate(mixed $value): string
    {
        if (! is_string($value) || blank($value)) {
            throw new InvalidArgumentException('Enter a valid expense date');
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($parsed === false || $parsed->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Enter a valid expense date');
        }

        return $value;
    }

    protected static function transitionNote(string $expenseName, ?string $expenseNote): string
    {
        $label = 'Expense: '.$expenseName;

        if (filled($expenseNote)) {
            return $label.' — '.$expenseNote;
        }

        return $label;
    }

    protected function reverseSpentTransition(): void
    {
        $transition = Transition::query()
            ->where('transitionable_type', $this->getMorphClass())
            ->where('transitionable_id', $this->id)
            ->where('type', TransitionType::Spent)
            ->lockForUpdate()
            ->first();

        if ($transition === null) {
            return;
        }

        $amount = round((float) $transition->amount, 2);
        $account = $transition->account()->lockForUpdate()->firstOrFail();
        $account->increment('current_balance', $amount);
        $transition->delete();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'expense_amount' => 'decimal:2',
        ];
    }
}
