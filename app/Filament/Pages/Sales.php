<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Account;
use App\Models\Order;
use App\Models\OrderDetail;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use UnitEnum;

class Sales extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'sales';

    protected static ?string $navigationLabel = 'Sales';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Sale & Purchase';

    protected static ?int $navigationSort = 1;

    #[Url(as: 'reordering')]
    #[Locked]
    public bool $isTableReordering = false;

    /**
     * @var array<string, mixed>|null
     */
    #[Url(as: 'filters')]
    public ?array $tableFilters = null;

    #[Url(as: 'grouping')]
    public ?string $tableGrouping = null;

    /**
     * @var ?string
     */
    #[Url(as: 'search')]
    public $tableSearch = '';

    #[Url(as: 'sort')]
    public ?string $tableSort = null;

    public bool $showDuePaymentModal = false;

    public ?int $due_payment_order_id = null;

    public float $due_payment_total = 0.0;

    public float $customer_advance = 0.0;

    public string $payment_date = '';

    public string $payment_note = '';

    public bool $use_customer_wallet = false;

    public string $wallet_pay_amount = '';

    /**
     * @var array<int, array{account_id: int|string|null, amount: string}>
     */
    public array $payment_rows = [];

    public function getTitle(): string|Htmlable
    {
        return 'Sales';
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_no')
                    ->label('Invoice No.')
                    ->wrapHeader()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('customer.name')
                    ->label('Customer')
                    ->wrapHeader()
                    ->sortable()
                    ->searchable()
                    ->color(fn (Order $record): ?string => filled($record->customer?->uuid) ? 'info' : null)
                    ->url(fn (Order $record): ?string => filled($record->customer?->uuid)
                        ? CustomerResource::getUrl('index', [
                            'filters' => [
                                'customer' => ['value' => $record->customer->uuid],
                            ],
                        ])
                        : null),
                TextColumn::make('items')
                    ->label('Items')
                    ->wrapHeader()
                    ->state(function (Order $record): array {
                        return $record->details
                            ->map(fn (OrderDetail $line): string => ($line->product?->product_name ?? 'Item').' * '.$line->qty_in_text)
                            ->all();
                    })
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->wrap()
                    ->width('18rem')
                    ->placeholder('—'),
                TextColumn::make('date')
                    ->label('Date')
                    ->wrapHeader()
                    ->date()
                    ->sortable(),
                TextColumn::make('discount_amount')
                    ->label('Discount')
                    ->wrapHeader()
                    ->money()
                    ->sortable(),
                TextColumn::make('receivable')
                    ->label('Receivable')
                    ->wrapHeader()
                    ->money()
                    ->sortable(),
                TextColumn::make('paid')
                    ->label('Paid')
                    ->wrapHeader()
                    ->money()
                    ->sortable(),
                TextColumn::make('product_returned')
                    ->label('Product Returned')
                    ->wrapHeader()
                    ->money()
                    ->sortable(),
                TextColumn::make('due')
                    ->label('Due')
                    ->wrapHeader()
                    ->money()
                    ->sortable(),
                TextColumn::make('purchase_cost')
                    ->label('Purchase Cost')
                    ->wrapHeader()
                    ->money()
                    ->sortable(),
                TextColumn::make('profit')
                    ->label('Profit')
                    ->wrapHeader()
                    ->money()
                    ->sortable(),
                TextColumn::make('is_paid')
                    ->label('Status')
                    ->wrapHeader()
                    ->badge()
                    ->state(fn (Order $record): string => $record->is_paid ? 'Paid' : 'Due')
                    ->color(fn (string $state): string => $state === 'Paid' ? 'success' : 'danger'),
            ])
            ->defaultSort('date', 'desc')
            ->toolbarActions([])
            ->recordActions([
                ActionGroup::make([
                    Action::make('addPayment')
                        ->label('Add payment')
                        ->icon(Heroicon::OutlinedBanknotes)
                        ->visible(fn (Order $record): bool => round((float) $record->due, 2) > 0)
                        ->modalHidden()
                        ->action(function (Order $record): void {
                            $this->openDuePayment($record);
                        }),
                    Action::make('return')
                        ->label('Return')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->url(fn (Order $record): string => SaleReturn::getUrl(['order' => $record])),
                    Action::make('edit')
                        ->label('Edit')
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->url(fn (Order $record): string => SaleEdit::getUrl(['order' => $record])),
                    DeleteAction::make()
                        ->successNotification(null)
                        ->using(function (Order $record): bool {
                            if (! $record->canVoid()) {
                                Notification::make()
                                    ->title(__('You cannot delete this sale'))
                                    ->body(__('Cannot delete: this sale has a return.'))
                                    ->danger()
                                    ->send();

                                return false;
                            }

                            try {
                                $record->void();
                            } catch (InvalidArgumentException $exception) {
                                Notification::make()
                                    ->title(__('You cannot delete this sale'))
                                    ->body($exception->getMessage())
                                    ->danger()
                                    ->send();

                                return false;
                            }

                            Notification::make()
                                ->title(__('Sale deleted'))
                                ->success()
                                ->send();

                            return true;
                        }),

                ])
                    ->label('Actions')
                    ->button()
                    ->size('sm')
                    ->icon(Heroicon::OutlinedCog6Tooth),

            ]);
    }

    /**
     * @return Builder<Order>
     */
    #[Unexposed]
    protected function getTableQuery(): Builder
    {
        return Order::query()
            ->with(['customer', 'details.product']);
    }

    public function openDuePayment(Order $order): void
    {
        $due = round((float) $order->due, 2);

        if ($due <= 0) {
            return;
        }

        $accountId = array_key_first($this->paymentAccountOptions());

        $this->due_payment_order_id = $order->id;
        $this->due_payment_total = $due;
        $this->customer_advance = round(max(0, -1 * (float) $order->customer?->wallet_balance), 2);
        $this->payment_date = now()->toDateString();
        $this->payment_note = '';
        $this->use_customer_wallet = false;
        $this->wallet_pay_amount = '';
        $this->payment_rows = [[
            'account_id' => $accountId !== null ? (string) $accountId : '',
            'amount' => '',
        ]];
        $this->showDuePaymentModal = true;
    }

    public function closeDuePaymentModal(): void
    {
        $this->showDuePaymentModal = false;
    }

    /**
     * @param  array<int, array{account_id?: int|string|null, amount?: string|null}>|null  $paymentRows
     */
    public function submitDuePayment(?array $paymentRows = null, ?string $walletPayAmount = null, ?bool $useCustomerWallet = null): void
    {
        if (is_array($paymentRows)) {
            $this->payment_rows = array_values($paymentRows);
        }

        if ($useCustomerWallet !== null) {
            $this->use_customer_wallet = $useCustomerWallet;
        }

        if ($walletPayAmount !== null) {
            $this->wallet_pay_amount = $walletPayAmount;
        }

        if (! $this->use_customer_wallet) {
            $this->wallet_pay_amount = '';
        }

        $this->payment_note = trim($this->payment_note);

        $order = Order::query()->find($this->due_payment_order_id);

        if ($order === null) {
            Notification::make()
                ->title(__('Please select an invoice first'))
                ->danger()
                ->send();

            return;
        }

        $message = $this->duePaymentError($order);

        if (filled($message)) {
            Notification::make()
                ->title($message)
                ->danger()
                ->send();

            return;
        }

        try {
            $order->payDue(
                payments: $this->cashPayments(),
                walletPaid: $this->walletPayAmount(),
                date: $this->payment_date,
                note: blank($this->payment_note) ? null : $this->payment_note,
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $this->showDuePaymentModal = false;
        $this->payment_note = '';
        $this->wallet_pay_amount = '';
        $this->use_customer_wallet = false;
        $this->payment_rows = [];

        Notification::make()
            ->title(__('Payment saved'))
            ->success()
            ->send();
    }

    /**
     * @return array<int, string>
     */
    public function paymentAccountOptions(): array
    {
        return Account::selectableOptions();
    }

    public function duePaymentError(Order $order): ?string
    {
        if ($this->paymentDateError() !== null) {
            return __('Enter a valid payment date');
        }

        if (mb_strlen($this->payment_note) > 1000) {
            return __('Note is too long');
        }

        $due = round((float) $order->due, 2);
        $seen = [];

        foreach ($this->payment_rows as $row) {
            $amount = $this->paymentAmount($row['amount'] ?? null);

            if ($amount === null) {
                return __('Enter a valid amount');
            }

            $accountId = (int) ($row['account_id'] ?? 0);

            if ($amount === 0.0) {
                continue;
            }

            if ($accountId < 1 || ! Account::query()->enabled()->whereKey($accountId)->exists()) {
                return __('Please select a transaction account');
            }

            if (array_key_exists($accountId, $seen)) {
                return __('Each account can be used once');
            }

            $seen[$accountId] = $amount;
        }

        if ($this->use_customer_wallet && $this->paymentAmount($this->wallet_pay_amount) === null) {
            return __('Enter a valid amount');
        }

        $walletPaid = $this->walletPayAmount();
        $paying = round(array_sum($seen) + $walletPaid, 2);
        $advance = round(max(0, -1 * (float) $order->customer?->wallet_balance), 2);

        if ($due <= 0) {
            return __('This invoice has no due');
        }

        if ($paying <= 0) {
            return __('Enter a valid amount');
        }

        if ($paying > $due) {
            return __('Pay amount cannot exceed the amount due');
        }

        if ($walletPaid > $advance) {
            return __('Customer wallet payment cannot exceed the advance');
        }

        return null;
    }

    /**
     * @return array<int, array{account_id: int, amount: float}>
     */
    private function cashPayments(): array
    {
        $payments = [];

        foreach ($this->payment_rows as $row) {
            $amount = $this->paymentAmount($row['amount'] ?? null) ?? 0.0;
            $accountId = (int) ($row['account_id'] ?? 0);

            if ($amount === 0.0 || $accountId < 1) {
                continue;
            }

            $payments[] = [
                'account_id' => $accountId,
                'amount' => $amount,
            ];
        }

        return $payments;
    }

    private function walletPayAmount(): float
    {
        if (! $this->use_customer_wallet) {
            return 0.0;
        }

        return round(max(0, (float) $this->wallet_pay_amount), 2);
    }

    private function paymentDateError(): ?string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $this->payment_date);

        if ($date === false || $date->format('Y-m-d') !== $this->payment_date) {
            return __('Enter a valid payment date');
        }

        return null;
    }

    private function paymentAmount(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_string($value)) {
            $value = trim($value);
        }

        if (! is_int($value) && ! is_float($value) && ! is_numeric($value)) {
            return null;
        }

        $amount = round((float) $value, 2);

        if (! is_finite($amount) || $amount < 0 || $amount > 9999999999.99) {
            return null;
        }

        return $amount;
    }

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                EmbeddedTable::make(),
                View::make('filament.pages.sale-due-payment-modal'),
            ]);
    }
}
