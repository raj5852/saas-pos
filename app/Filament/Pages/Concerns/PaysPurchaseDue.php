<?php

namespace App\Filament\Pages\Concerns;

use App\Models\Account;
use App\Models\Purchase;
use Filament\Notifications\Notification;
use InvalidArgumentException;

trait PaysPurchaseDue
{
    public bool $showDuePaymentModal = false;

    public ?int $due_payment_purchase_id = null;

    public float $due_payment_total = 0.0;

    public float $supplier_advance = 0.0;

    public string $payment_date = '';

    public string $payment_note = '';

    public bool $use_supplier_wallet = false;

    public string $wallet_pay_amount = '';

    /**
     * @var array<int, array{account_id: int|string|null, amount: string}>
     */
    public array $payment_rows = [];

    public function openDuePayment(Purchase $purchase): void
    {
        $due = round((float) $purchase->due, 2);

        if ($due <= 0) {
            return;
        }

        $accountId = array_key_first($this->paymentAccountOptions());

        $this->due_payment_purchase_id = $purchase->id;
        $this->due_payment_total = $due;
        $this->supplier_advance = round(max(0, (float) $purchase->supplier?->wallet_balance), 2);
        $this->payment_date = now()->toDateString();
        $this->payment_note = '';
        $this->use_supplier_wallet = false;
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
    public function submitDuePayment(?array $paymentRows = null, ?string $walletPayAmount = null, ?bool $useSupplierWallet = null): void
    {
        if (is_array($paymentRows)) {
            $this->payment_rows = array_values($paymentRows);
        }

        if ($useSupplierWallet !== null) {
            $this->use_supplier_wallet = $useSupplierWallet;
        }

        if ($walletPayAmount !== null) {
            $this->wallet_pay_amount = $walletPayAmount;
        }

        if (! $this->use_supplier_wallet) {
            $this->wallet_pay_amount = '';
        }

        $this->payment_note = trim($this->payment_note);

        $purchase = Purchase::query()->find($this->due_payment_purchase_id);

        if ($purchase === null) {
            Notification::make()
                ->title(__('Please select a bill first'))
                ->danger()
                ->send();

            return;
        }

        $message = $this->duePaymentError($purchase);

        if (filled($message)) {
            Notification::make()
                ->title($message)
                ->danger()
                ->send();

            return;
        }

        try {
            $purchase->payDue(
                payments: $this->cashPayments(),
                walletPaid: $this->walletPayAmount(),
                date: $this->payment_date,
                note: blank($this->payment_note) ? null : $this->payment_note,
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title(__($exception->getMessage()))
                ->danger()
                ->send();

            return;
        }

        $this->showDuePaymentModal = false;
        $this->payment_note = '';
        $this->wallet_pay_amount = '';
        $this->use_supplier_wallet = false;
        $this->payment_rows = [];
        $this->afterDuePaymentSaved();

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

    public function duePaymentError(Purchase $purchase): ?string
    {
        if ($this->paymentDateError() !== null) {
            return __('Enter a valid payment date');
        }

        if (mb_strlen($this->payment_note) > 1000) {
            return __('Note is too long');
        }

        $due = round((float) $purchase->due, 2);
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

        if ($this->use_supplier_wallet && $this->paymentAmount($this->wallet_pay_amount) === null) {
            return __('Enter a valid amount');
        }

        $walletPaid = $this->walletPayAmount();
        $paying = round(array_sum($seen) + $walletPaid, 2);
        $advance = round(max(0, (float) $purchase->supplier?->wallet_balance), 2);

        if ($due <= 0) {
            return __('This bill has no due');
        }

        if ($paying <= 0) {
            return __('Enter a valid amount');
        }

        if ($paying > $due) {
            return __('Pay amount cannot exceed total payable');
        }

        if ($walletPaid > $advance) {
            return __('Supplier wallet payment cannot exceed the advance');
        }

        return null;
    }

    protected function afterDuePaymentSaved(): void {}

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
        if (! $this->use_supplier_wallet) {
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
}
