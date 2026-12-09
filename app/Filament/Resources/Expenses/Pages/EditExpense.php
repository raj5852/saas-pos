<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\ExpenseResource;
use App\Models\Expense;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class EditExpense extends EditRecord
{
    protected static string $resource = ExpenseResource::class;

    protected function getRedirectUrl(): string
    {
        return ExpenseResource::getUrl('index');
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('Expense updated');
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->using(function (Expense $record): bool {
                    $record->void();

                    Notification::make()
                        ->title(__('Expense deleted'))
                        ->success()
                        ->send();

                    return true;
                })
                ->successNotification(null),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Expense $record */
        try {
            return $record->revise($data);
        } catch (InvalidArgumentException $exception) {
            $this->failExpenseSave($exception);
        }
    }

    /**
     * @return never
     */
    private function failExpenseSave(InvalidArgumentException $exception): void
    {
        $message = $exception->getMessage();

        Notification::make()
            ->title(__($message))
            ->danger()
            ->send();

        $translated = __($message);

        $fields = match ($message) {
            'Insufficient balance' => ['data.expense_amount' => $translated],
            'Please select a transaction account' => ['data.account_id' => $translated],
            'Enter a valid expense date' => ['data.expense_date' => $translated],
            default => ['data.expense_amount' => $translated],
        };

        throw ValidationException::withMessages($fields);
    }
}
