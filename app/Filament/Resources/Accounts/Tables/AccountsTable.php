<?php

namespace App\Filament\Resources\Accounts\Tables;

use App\Filament\Resources\Accounts\AccountResource;
use App\Filament\Resources\Accounts\Schemas\AccountBalanceModalForm;
use App\Filament\Resources\Accounts\Schemas\AccountTransferModalForm;
use App\Models\Account;
use App\Models\Owner;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('opening_balance')
                    ->money(),
                TextColumn::make('current_balance')
                    ->money(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('addBalance')
                    ->label('Add Balance')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->color('success')
                    ->modalIcon(Heroicon::OutlinedBanknotes)
                    ->modalHeading('Add balance')
                    ->modalEyebrow('Account')
                    ->modalDescription(fn (Account $record): string => sprintf(
                        'Add funds to %s. Current balance: ৳%s.',
                        $record->name,
                        number_format((float) $record->current_balance, 2),
                    ))
                    ->modalSubmitActionLabel('Add balance')
                    ->schema(AccountBalanceModalForm::forDeposit())
                    ->action(function (Account $record, array $data): void {
                        $owner = Owner::query()->findOrFail($data['owner_id']);

                        $record->receiveFunds(
                            (float) $data['amount'],
                            $data['note'] ?? null,
                            $owner,
                        );

                        Notification::make()
                            ->title('Balance added')
                            ->success()
                            ->send();
                    }),
                Action::make('withdrawBalance')
                    ->label('Withdraw Balance')
                    ->icon(Heroicon::OutlinedMinusCircle)
                    ->color('danger')
                    ->modalIcon(Heroicon::OutlinedArrowDownCircle)
                    ->modalHeading('Withdraw balance')
                    ->modalEyebrow('Account')
                    ->modalDescription(fn (Account $record): string => sprintf(
                        'Withdraw funds from %s. Current balance: ৳%s.',
                        $record->name,
                        number_format((float) $record->current_balance, 2),
                    ))
                    ->modalSubmitActionLabel('Withdraw balance')
                    ->schema(AccountBalanceModalForm::forWithdraw())
                    ->action(function (Account $record, array $data): void {
                        $amount = (float) $data['amount'];

                        if (! $record->hasSufficientBalance($amount)) {
                            Notification::make()
                                ->title('Insufficient balance')
                                ->danger()
                                ->send();

                            return;
                        }

                        $owner = Owner::query()->findOrFail($data['owner_id']);

                        $record->withdrawFunds(
                            $amount,
                            $data['note'] ?? null,
                            $owner,
                        );

                        Notification::make()
                            ->title('Balance withdrawn')
                            ->success()
                            ->send();
                    }),
                Action::make('transfer')
                    ->label('Transfer')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->color('info')
                    ->modalIcon(Heroicon::OutlinedArrowsRightLeft)
                    ->modalHeading('Transfer balance')
                    ->modalEyebrow('From account')
                    ->modalDescription(fn (Account $record): string => sprintf(
                        'Transfer funds out of %s. Current balance: ৳%s.',
                        $record->name,
                        number_format((float) $record->current_balance, 2),
                    ))
                    ->modalSubmitActionLabel('Transfer')
                    ->schema(fn (Account $record): array => AccountTransferModalForm::forTransfer($record))
                    ->action(function (Account $record, array $data): void {
                        $amount = (float) $data['amount'];

                        if (! $record->hasSufficientBalance($amount)) {
                            Notification::make()
                                ->title('Insufficient balance')
                                ->danger()
                                ->send();

                            return;
                        }

                        $destination = Account::query()->findOrFail($data['to_account_id']);

                        $record->transferFundsTo(
                            $destination,
                            $amount,
                            $data['note'] ?? null,
                        );

                        Notification::make()
                            ->title('Transfer completed')
                            ->success()
                            ->send();
                    }),
                Action::make('history')
                    ->label('History')
                    ->icon(Heroicon::OutlinedClock)
                    ->color('gray')
                    ->url(fn (Account $record): string => AccountResource::getUrl('history', ['record' => $record])),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // DeleteBulkAction::make(),
                ]),
            ]);
    }
}
