<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\ExpenseResource;
use App\Models\Expense;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class CreateExpense extends CreateRecord
{
    protected static string $resource = ExpenseResource::class;

    protected static bool $canCreateAnother = false;

    protected function getRedirectUrl(): string
    {
        return ExpenseResource::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Expense recorded';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return Expense::record($data);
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
            ->title($message)
            ->danger()
            ->send();

        $fields = match ($message) {
            'Insufficient balance' => ['data.expense_amount' => $message],
            'Please select a transaction account' => ['data.account_id' => $message],
            'Enter a valid expense date' => ['data.expense_date' => $message],
            default => ['data.expense_amount' => $message],
        };

        throw ValidationException::withMessages($fields);
    }
}
