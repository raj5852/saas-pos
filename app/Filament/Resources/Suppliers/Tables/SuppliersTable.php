<?php

namespace App\Filament\Resources\Suppliers\Tables;

use App\Filament\Actions\CurrentPageFilamentExportHeaderAction;
use App\Filament\Pages\SupplierLedgers;
use App\Models\Account;
use App\Models\Setting;
use App\Models\Supplier;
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

class SuppliersTable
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
                TextColumn::make('purchase_payable')
                    ->label(__('Payable'))
                    ->state(fn (Supplier $record): float => $record->purchasePayable())
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state)),
                TextColumn::make('purchase_paid')
                    ->label(__('Paid'))
                    ->state(fn (Supplier $record): float => $record->purchasePaid())
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state)),
                TextColumn::make('purchase_due')
                    ->label(__('Purchase Due'))
                    ->state(fn (Supplier $record): float => $record->purchaseDue())
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state)),
                TextColumn::make('opening_wallet')
                    ->label(__('Wallet Balance'))
                    ->state(fn (Supplier $record): string => $record->openingWalletLabel())
                    ->color(fn (Supplier $record): string => $record->openingWalletColor()),
                TextColumn::make('total_due')
                    ->label(__('Total Due'))
                    ->state(fn (Supplier $record): string => $record->totalDueLabel())
                    ->color(fn (Supplier $record): string => $record->totalDueColor())
                    ->summarize(self::totalDueSummary()),
            ])
            ->defaultSort('created_at')
            ->filters([
                SelectFilter::make('supplier')
                    ->label(__('Supplier'))
                    ->options(fn (): array => SupplierLedgerTable::supplierOptions(excludingDefault: true))
                    ->optionsLimit(30)
                    ->getSearchResultsUsing(fn (?string $search): array => SupplierLedgerTable::supplierOptions($search, excludingDefault: true))
                    ->getOptionLabelUsing(fn (?string $value): ?string => filled($value)
                        ? Supplier::query()->where('uuid', $value)->value('name')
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
                    ->fileName('suppliers')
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
                        ->url(fn (Supplier $record): string => SupplierLedgers::getUrl([
                            'filters' => [
                                'supplier' => ['value' => $record->uuid],
                            ],
                        ])),
                    Action::make('manageWallet')
                        ->label(__('Manage wallet'))
                        ->icon(Heroicon::OutlinedBanknotes)
                        ->modalHeading(fn (Supplier $record): string => $record->name)
                        ->modalDescription(fn (Supplier $record): string => 'এখন: '.$record->openingWalletLabel())
                        ->fillForm(fn (Supplier $record): array => $record->walletPaymentForm())
                        ->schema([
                            Select::make('payment_type')
                                ->label(__('Payment type'))
                                ->options([
                                    'received' => 'Cash receive — সাপ্লায়ার দেবে',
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
                        ->action(function (Supplier $record, array $data): void {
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

                            $account->settleSupplierWallet(
                                $record,
                                (string) $data['payment_type'],
                                $amount,
                                $data['note'] ?? null,
                            );
                        })
                        ->successNotificationTitle(__('Wallet updated')),
                    EditAction::make()
                        ->visible(fn (Supplier $record): bool => ! $record->is_default),
                    self::makeDeleteAction(DeleteAction::make())
                        ->visible(fn (Supplier $record): bool => ! $record->is_default),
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
            ->using(fn (QueryBuilder $query): float => Supplier::sumListedTotalDue($query))
            ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state));
    }

    public static function makeDeleteAction(DeleteAction $action): DeleteAction
    {
        return $action
            ->successNotification(null)
            ->using(function (Supplier $record): bool {
                $refusal = $record->deleteRefusal();

                if ($refusal !== null) {
                    Notification::make()
                        ->title(__('Cannot delete supplier'))
                        ->body(__($refusal))
                        ->danger()
                        ->send();

                    return false;
                }

                $record->delete();

                Notification::make()
                    ->title(__('Supplier deleted'))
                    ->success()
                    ->send();

                return true;
            });
    }
}
