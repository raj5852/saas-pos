<?php

namespace App\Filament\Pages;

use App\Enums\SupplierLedgerType;
use App\Enums\TransitionType;
use App\Filament\Concerns\TranslatesNavigation;
use App\Filament\Pages\Concerns\PaysPurchaseDue;
use App\Models\Purchase;
use App\Models\SupplierLedger;
use App\Models\Transition;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;

class PurchaseReport extends Page
{
    use HasPageShield;
    use PaysPurchaseDue;
    use TranslatesNavigation;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'manage-purchases/{purchase}/report';

    protected string $view = 'filament.pages.purchase-report';

    public Purchase $purchase;

    public bool $showDeletePaymentModal = false;

    public ?string $delete_payment_kind = null;

    public ?int $delete_payment_id = null;

    public float $delete_payment_amount = 0.0;

    public string $delete_payment_destination = '';

    public function mount(Purchase $purchase): void
    {
        $this->purchase = $purchase->load('supplier');
    }

    public function getTitle(): string|Htmlable
    {
        return __('Purchase report');
    }

    public function openDeletePayment(string $kind, int $id): void
    {
        $payment = collect($this->payments())->first(
            fn (array $row): bool => $row['kind'] === $kind && $row['id'] === $id,
        );

        if ($payment === null) {
            return;
        }

        $this->delete_payment_kind = $kind;
        $this->delete_payment_id = $id;
        $this->delete_payment_amount = $payment['amount'];
        $this->delete_payment_destination = $payment['destination'];
        $this->showDeletePaymentModal = true;
    }

    public function closeDeletePaymentModal(): void
    {
        $this->showDeletePaymentModal = false;
    }

    public function confirmDeletePayment(): void
    {
        if ($this->delete_payment_kind === null || $this->delete_payment_id === null) {
            return;
        }

        $kind = $this->delete_payment_kind;
        $id = $this->delete_payment_id;
        $this->showDeletePaymentModal = false;
        $this->deletePayment($kind, $id);
    }

    public function deletePayment(string $kind, int $id): void
    {
        try {
            $this->purchase->voidPayment($kind, $id);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title(__('You cannot delete this payment'))
                ->body(__($exception->getMessage()))
                ->danger()
                ->send();

            return;
        }

        $this->purchase->refresh()->load('supplier');

        Notification::make()
            ->title(__('Payment deleted'))
            ->success()
            ->send();
    }

    public function openPurchasePayment(): void
    {
        $this->purchase->refresh()->load('supplier');
        $this->openDuePayment($this->purchase);
    }

    protected function afterDuePaymentSaved(): void
    {
        $this->purchase->refresh()->load('supplier');
    }

    /**
     * @return list<array{kind: string, id: int, date: string, amount: float, destination: string}>
     */
    public function payments(): array
    {
        $cash = Transition::query()
            ->with('account')
            ->where('transitionable_type', $this->purchase->getMorphClass())
            ->where('transitionable_id', $this->purchase->id)
            ->where('type', TransitionType::Spent)
            ->orderBy('date')
            ->orderBy('id')
            ->get()
            ->map(fn (Transition $transition): array => [
                'kind' => 'cash',
                'id' => $transition->id,
                'sort' => ($transition->date?->format('Y-m-d') ?? '').'-'.$transition->id,
                'date' => $transition->date?->format('M j, Y') ?? '',
                'amount' => round((float) $transition->amount, 2),
                'destination' => $transition->account?->name ?? 'the account',
            ]);

        $voidedWalletIds = $this->purchase->voidedWalletLedgerIds();

        $wallet = $this->purchase->supplier?->ledgers()
            ->where('type', SupplierLedgerType::Wallet)
            ->where('ledgerable_type', $this->purchase->getMorphClass())
            ->where('ledgerable_id', $this->purchase->id)
            ->where('debit', '>', 0)
            ->when($voidedWalletIds !== [], fn ($query) => $query->whereNotIn('id', $voidedWalletIds))
            ->orderBy('date')
            ->orderBy('id')
            ->get()
            ->map(fn (SupplierLedger $ledger): array => [
                'kind' => 'wallet',
                'id' => $ledger->id,
                'sort' => ($ledger->date?->format('Y-m-d') ?? '').'-'.$ledger->id,
                'date' => $ledger->date?->format('M j, Y') ?? '',
                'amount' => round((float) $ledger->debit, 2),
                'destination' => 'the supplier wallet',
            ]) ?? collect();

        return $cash
            ->concat($wallet)
            ->sortBy('sort')
            ->map(fn (array $payment): array => [
                'kind' => $payment['kind'],
                'id' => $payment['id'],
                'date' => $payment['date'],
                'amount' => $payment['amount'],
                'destination' => $payment['destination'],
            ])
            ->values()
            ->all();
    }
}
