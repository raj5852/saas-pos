<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Filament\Actions\CurrentPageFilamentExportHeaderAction;
use App\Filament\Pages\CustomerLedgers;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Setting;
use Barryvdh\DomPDF\PDF;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('Email'))
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('phone')
                    ->label(__('Phone'))
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('address')
                    ->label(__('Address'))
                    ->limit(40)
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('sale_receivable')
                    ->label(__('Receivable'))
                    ->state(fn (Customer $record): float => $record->saleReceivable())
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state)),
                TextColumn::make('sale_paid')
                    ->label(__('Paid'))
                    ->state(fn (Customer $record): float => $record->salePaid())
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state)),
                TextColumn::make('sale_due')
                    ->label(__('Sale Due'))
                    ->state(fn (Customer $record): float => $record->saleDue())
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state)),
                TextColumn::make('opening_wallet')
                    ->label(__('Wallet Balance'))
                    ->state(fn (Customer $record): string => $record->openingWalletLabel())
                    ->color(fn (Customer $record): string => $record->openingWalletColor()),
                TextColumn::make('total_due')
                    ->label(__('Total Due'))
                    ->state(fn (Customer $record): string => $record->totalDueLabel())
                    ->color(fn (Customer $record): string => $record->totalDueColor())
                    ->summarize(self::totalDueSummary()),
            ])
            ->defaultSort('created_at')
            ->filters([
                SelectFilter::make('customer')
                    ->label(__('Customer'))
                    ->options(fn (): array => CustomerLedgerTable::customerOptions(excludingDefault: true))
                    ->optionsLimit(30)
                    ->getSearchResultsUsing(fn (?string $search): array => CustomerLedgerTable::customerOptions($search, excludingDefault: true))
                    ->getOptionLabelUsing(fn (?string $value): ?string => filled($value)
                        ? Customer::query()->where('uuid', $value)->value('name')
                        : null)
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->query(function (Builder $query, array $data): Builder {
                        $uuid = $data['value'] ?? null;

                        if (blank($uuid)) {
                            return $query;
                        }

                        return $query->where('uuid', $uuid);
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->headerActions([
                CurrentPageFilamentExportHeaderAction::make('export')
                    ->label(__('Export PDF'))
                    ->fileName('customers')
                    ->disableAdditionalColumns()
                    ->defaultFormat('pdf')
                    ->defaultPageOrientation('landscape')
                    ->modifyPdfWriter(fn (PDF $writer): PDF => $writer->setPaper('a4', 'landscape')),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('ledger')
                        ->label(__('Ledger'))
                        ->icon(Heroicon::OutlinedBookOpen)
                        ->url(fn (Customer $record): string => CustomerLedgers::getUrl([
                            'filters' => [
                                'customer' => ['value' => $record->uuid],
                            ],
                        ])),
                    Action::make('manageWallet')
                        ->label(__('Manage wallet'))
                        ->icon(Heroicon::OutlinedBanknotes)
                        ->modalHeading(fn (Customer $record): string => $record->name)
                        ->modalDescription(fn (Customer $record): string => 'এখন: '.$record->openingWalletLabel())
                        ->fillForm(fn (Customer $record): array => $record->walletPaymentForm())
                        ->schema([
                            Select::make('payment_type')
                                ->label(__('Payment type'))
                                ->options([
                                    'received' => 'Cash receive — কাস্টমার দেবে',
                                    'pay' => 'Cash pay — দোকান দেবে',
                                ])
                                ->required()
                                ->native(false),
                            TextInput::make('amount')
                                ->label(__('Amount'))
                                ->numeric()
                                ->inputMode('decimal')
                                ->minValue(0)
                                ->maxValue(9999999999.99)
                                ->step(0.01)
                                ->required()
                                ->live(onBlur: true)
                                ->prefix(fn (): string => Setting::currencyName()),
                            Select::make('account_id')
                                ->label(__('Account'))
                                ->options(fn (): array => Account::selectableOptions())
                                ->searchable()
                                ->native(false)
                                ->required(),
                            Textarea::make('note')
                                ->label(__('Note'))
                                ->rows(3)
                                ->maxLength(65535),
                        ])
                        ->action(function (Customer $record, array $data): void {
                            $amount = round((float) $data['amount'], 2);

                            if ($amount <= 0) {
                                return;
                            }

                            $account = Account::query()->enabled()->find($data['account_id']);

                            if ($account === null) {
                                Notification::make()
                                    ->title(__('Please select a transaction account'))
                                    ->danger()
                                    ->send();

                                return;
                            }

                            $account->settleCustomerWallet(
                                $record,
                                (string) $data['payment_type'],
                                $amount,
                                $data['note'] ?? null,
                            );
                        })
                        ->successNotificationTitle(__('Wallet updated')),
                    EditAction::make()
                        ->visible(fn (Customer $record): bool => ! $record->is_default),
                    self::makeDeleteAction(DeleteAction::make())
                        ->visible(fn (Customer $record): bool => ! $record->is_default),
                ])
                    ->label(__('Actions'))
                    ->button()
                    ->size('sm')
                    ->icon(Heroicon::OutlinedCog6Tooth),
            ]);
    }

    private static function totalDueSummary(): Summarizer
    {
        return Summarizer::make()
            ->label(__('Total due'))
            ->using(fn (QueryBuilder $query): float => Customer::sumListedTotalDue($query))
            ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state));
    }

    public static function makeDeleteAction(DeleteAction $action): DeleteAction
    {
        return $action
            ->successNotification(null)
            ->using(function (Customer $record): bool {
                $refusal = $record->deleteRefusal();

                if ($refusal !== null) {
                    Notification::make()
                        ->title(__('Cannot delete customer'))
                        ->body(__($refusal))
                        ->danger()
                        ->send();

                    return false;
                }

                $record->delete();

                Notification::make()
                    ->title(__('Customer deleted'))
                    ->success()
                    ->send();

                return true;
            });
    }
}
