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
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use InvalidArgumentException;

class AccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('opening_balance')
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : signedMoney((float) $state)),
                TextColumn::make('current_balance')
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : signedMoney((float) $state)),
                ToggleColumn::make('is_enabled')
                    ->label(__('Enabled'))
                    ->disabled(fn (Account $record): bool => self::isOnlyEnabledAccount($record))
                    ->tooltip(fn (Account $record): ?string => self::isOnlyEnabledAccount($record)
                        ? __('At least one account must stay enabled.')
                        : null)
                    ->updateStateUsing(function (Account $record, mixed $state): mixed {
                        $enabled = filter_var($state, FILTER_VALIDATE_BOOLEAN);

                        try {
                            if ($enabled) {
                                $record->enable();
                            } else {
                                $record->disable();
                            }
                        } catch (InvalidArgumentException $exception) {
                            Notification::make()
                                ->title(__($exception->getMessage()))
                                ->danger()
                                ->send();

                            return ['error' => __($exception->getMessage())];
                        }

                        Notification::make()
                            ->title($enabled ? __('Account enabled') : __('Account disabled'))
                            ->success()
                            ->send();

                        return $enabled;
                    }),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('addBalance')
                    ->label(__('Add Balance'))
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->color('success')
                    ->modalIcon(Heroicon::OutlinedBanknotes)
                    ->modalHeading(__('Add balance'))
                    ->modalEyebrow(__('Account'))
                    ->modalDescription(fn (Account $record): string => sprintf(
                        'Add funds to %s. Current balance: %s.',
                        $record->name,
                        money((float) $record->current_balance),
                    ))
                    ->modalSubmitActionLabel(__('Add balance'))
                    ->schema(AccountBalanceModalForm::forDeposit())
                    ->action(function (Account $record, array $data): void {
                        $owner = Owner::query()->findOrFail($data['owner_id']);

                        $record->receiveFunds(
                            (float) $data['amount'],
                            $data['note'] ?? null,
                            $owner,
                        );

                        Notification::make()
                            ->title(__('Balance added'))
                            ->success()
                            ->send();
                    }),
                Action::make('withdrawBalance')
                    ->label(__('Withdraw Balance'))
                    ->icon(Heroicon::OutlinedMinusCircle)
                    ->color('danger')
                    ->modalIcon(Heroicon::OutlinedArrowDownCircle)
                    ->modalHeading(__('Withdraw balance'))
                    ->modalEyebrow(__('Account'))
                    ->modalDescription(fn (Account $record): string => sprintf(
                        'Withdraw funds from %s. Current balance: %s.',
                        $record->name,
                        money((float) $record->current_balance),
                    ))
                    ->modalSubmitActionLabel(__('Withdraw balance'))
                    ->schema(AccountBalanceModalForm::forWithdraw())
                    ->action(function (Account $record, array $data): void {
                        $amount = (float) $data['amount'];

                        if (! $record->hasSufficientBalance($amount)) {
                            Notification::make()
                                ->title(__('Insufficient balance'))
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
                            ->title(__('Balance withdrawn'))
                            ->success()
                            ->send();
                    }),
                Action::make('transfer')
                    ->label(__('Transfer'))
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->color('info')
                    ->modalIcon(Heroicon::OutlinedArrowsRightLeft)
                    ->modalHeading(__('Transfer balance'))
                    ->modalEyebrow(__('From account'))
                    ->modalDescription(fn (Account $record): string => __('Transfer funds out of :account. Current balance: :balance.', [
                        'account' => $record->name,
                        'balance' => money((float) $record->current_balance),
                    ]))
                    ->modalSubmitActionLabel(__('Transfer'))
                    ->schema(fn (Account $record): array => AccountTransferModalForm::forTransfer($record))
                    ->action(function (Account $record, array $data): void {
                        $amount = (float) $data['amount'];

                        if (! $record->hasSufficientBalance($amount)) {
                            Notification::make()
                                ->title(__('Insufficient balance'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $destination = Account::query()->enabled()->find($data['to_account_id']);

                        if ($destination === null) {
                            Notification::make()
                                ->title(__('Please select a transaction account'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->transferFundsTo(
                            $destination,
                            $amount,
                            $data['note'] ?? null,
                        );

                        Notification::make()
                            ->title(__('Transfer completed'))
                            ->success()
                            ->send();
                    }),
                Action::make('history')
                    ->label(__('History'))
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

    private static function isOnlyEnabledAccount(Account $record): bool
    {
        return $record->is_enabled
            && ! Account::query()->enabled()->whereKeyNot($record->getKey())->exists();
    }
}
