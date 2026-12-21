<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Filament\Resources\Suppliers\Schemas\SupplierForm;
use App\Models\Account;
use App\Models\Product;
use App\Models\ProductImei;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\StockInTextConverter;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use DateTimeImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
/**
 * @property-read Schema $form
 */
use InvalidArgumentException;
use UnitEnum;

class AddPurchase extends Page
{
    use HasPageShield;
    use TranslatesNavigation;

    public const MAX_PURCHASE_QUANTITY = 999_999;

    public const MAX_PURCHASE_MONEY = 9_999_999_999.99;

    public const MAX_IMEI_LENGTH = ProductImei::MAX_LENGTH;

    public const MAX_IMEI_TAGS = ProductImei::MAX_PER_LINE;

    protected static ?string $slug = 'add-purchase';

    protected static ?string $navigationLabel = 'Add purchase';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = 'Sale & Purchase';

    protected static ?int $navigationSort = 4;

    public ?int $supplier_id = null;

    public string $purchase_date = '';

    public ?int $product_id = null;

    /**
     * @var array<int, array{
     *     product_id: int,
     *     product_name: string,
     *     rate: string,
     *     has_sub_unit: bool,
     *     main_unit_name: string,
     *     sub_unit_name: ?string,
     *     related_by_value: ?int,
     *     qty_main: int,
     *     qty_sub: int,
     *     quantity_in_sub_units: int,
     *     qty_in_text: string,
     *     sub_total: string,
     *     has_imei: bool,
     *     imeis: list<string>,
     * }>
     */
    public array $lines = [];

    public ?int $imeiFocusIndex = null;

    public bool $showPaymentModal = false;

    public string $payment_note = '';

    /**
     * @var array<int, array{account_id: int|string|null, amount: string}>
     */
    public array $payment_rows = [];

    public string $wallet_pay_amount = '';

    public bool $use_supplier_wallet = false;

    public float $payment_total_payable = 0.0;

    public float $supplier_advance = 0.0;

    public function mount(): void
    {
        $this->purchase_date = now()->toDateString();
    }

    public function appendProductLine(int $productId): void
    {
        $product = Product::query()->find($productId);

        if ($product === null) {
            return;
        }

        foreach ($this->lines as $index => $line) {
            if ($line['product_id'] === $productId) {
                if (! empty($line['has_imei'])) {
                    $this->imeiFocusIndex = $index;

                    return;
                }

                $this->lines[$index]['qty_main']++;
                $this->normalizeLineQuantities($this->lines[$index]);

                return;
            }
        }

        if (count($this->lines) >= Purchase::MAX_PURCHASE_LINES) {
            Notification::make()
                ->title(__('A purchase can include at most 50 products.'))
                ->danger()
                ->send();

            return;
        }

        $rate = number_format((float) $product->purchase_cost, 2, '.', '');
        $hasImei = (bool) $product->has_imei;

        $line = [
            'product_id' => $productId,
            'product_name' => $product->product_name,
            'rate' => $rate,
            'has_sub_unit' => $hasImei ? false : $product->hasSubUnitStock(),
            'main_unit_name' => $product->main_unit_name,
            'sub_unit_name' => $hasImei ? null : $product->sub_unit_name,
            'related_by_value' => $product->related_by_value !== null
                ? (int) $product->related_by_value
                : null,
            'qty_main' => $hasImei ? 0 : 1,
            'qty_sub' => 0,
            'quantity_in_sub_units' => 0,
            'qty_in_text' => '',
            'sub_total' => '0.00',
            'has_imei' => $hasImei,
            'imeis' => [],
        ];

        $this->normalizeLineQuantities($line);
        $this->lines[] = $line;

        if ($hasImei) {
            $this->imeiFocusIndex = count($this->lines) - 1;
        }
    }

    public function removeLine(int $index): void
    {
        if (! array_key_exists($index, $this->lines)) {
            return;
        }

        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    public function grandTotal(): float
    {
        return (float) array_sum(array_map(
            fn (array $line): float => (float) $line['sub_total'],
            $this->lines,
        ));
    }

    public function paymentValidationMessage(): ?string
    {
        if (blank($this->supplier_id)) {
            return __('Please select supplier first');
        }

        if ($this->lines === []) {
            return __('Please select product first');
        }

        return null;
    }

    public function attemptPayment(): void
    {
        $message = $this->paymentValidationMessage();

        if (filled($message)) {
            Notification::make()
                ->title($message)
                ->danger()
                ->send();

            return;
        }

        $message = $this->syncLineTotals() ?? $this->purchaseDateError();

        if (filled($message)) {
            Notification::make()
                ->title($message)
                ->danger()
                ->send();

            return;
        }

        $this->openPaymentModal();
    }

    public function openPaymentModal(): void
    {
        $this->payment_note = '';
        $this->wallet_pay_amount = '';
        $this->use_supplier_wallet = false;
        $this->payment_total_payable = round($this->grandTotal(), 2);
        $this->supplier_advance = $this->supplierAdvance();
        $accountId = Account::query()->enabled()->orderBy('name')->value('id');
        $this->payment_rows = [[
            'account_id' => $accountId === null ? '' : (string) $accountId,
            'amount' => '',
        ]];
        $this->showPaymentModal = true;
    }

    public function closePaymentModal(): void
    {
        $this->showPaymentModal = false;
    }

    public function addPaymentRow(): void
    {
        $this->payment_rows[] = [
            'account_id' => null,
            'amount' => '',
        ];
    }

    public function removePaymentRow(int $index): void
    {
        if (count($this->payment_rows) < 2 || ! array_key_exists($index, $this->payment_rows)) {
            return;
        }

        unset($this->payment_rows[$index]);
        $this->payment_rows = array_values($this->payment_rows);
    }

    public function updatedUseSupplierWallet(bool $use): void
    {
        if (! $use) {
            $this->wallet_pay_amount = '';
        }
    }

    public function applyFullPayment(): void
    {
        $this->use_supplier_wallet = false;
        $this->wallet_pay_amount = '';
        $currentRow = $this->payment_rows[0] ?? null;
        $accountId = is_array($currentRow) ? ($currentRow['account_id'] ?? null) : null;
        $accountId = filled($accountId) ? $accountId : Account::query()->enabled()->orderBy('name')->value('id');
        $this->payment_rows = [[
            'account_id' => $accountId,
            'amount' => number_format($this->grandTotal(), 2, '.', ''),
        ]];
    }

    public function fillRemainingOnRow(int $index): void
    {
        if (! array_key_exists($index, $this->payment_rows)) {
            return;
        }

        $otherCash = 0.0;

        foreach ($this->payment_rows as $rowIndex => $row) {
            if ($rowIndex === $index) {
                continue;
            }

            $otherCash += max(0, (float) ($row['amount'] ?? 0));
        }

        $remaining = round($this->grandTotal() - $otherCash - $this->walletPayAmount(), 2);
        $this->payment_rows[$index]['amount'] = number_format(max(0, $remaining), 2, '.', '');
    }

    public function applyAvailableAdvance(): void
    {
        $room = round($this->grandTotal() - $this->cashPaidAmount(), 2);
        $amount = min($this->supplierAdvance(), max(0, $room));
        $this->wallet_pay_amount = $amount > 0 ? number_format($amount, 2, '.', '') : '';
    }

    public function cashPaidAmount(): float
    {
        $total = 0.0;

        foreach ($this->payment_rows as $row) {
            $total += max(0, (float) ($row['amount'] ?? 0));
        }

        return round($total, 2);
    }

    public function walletPayAmount(): float
    {
        if (! $this->use_supplier_wallet) {
            return 0.0;
        }

        return round(max(0, (float) $this->wallet_pay_amount), 2);
    }

    public function supplierAdvance(): float
    {
        if (blank($this->supplier_id)) {
            return 0.0;
        }

        return round(max(0, (float) Supplier::query()->whereKey($this->supplier_id)->value('wallet_balance')), 2);
    }

    public function paymentDueAmount(): float
    {
        $total = round($this->grandTotal(), 2);
        $paid = $this->cashPaidAmount() + $this->walletPayAmount();

        if ($paid > $total) {
            $paid = $total;
        }

        return round($total - $paid, 2);
    }

    /**
     * @return array<int, string>
     */
    public function paymentAccountOptions(): array
    {
        return Account::selectableOptions();
    }

    public function submitPurchase(?array $paymentRows = null, ?string $walletPayAmount = null, ?bool $useSupplierWallet = null): void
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

        $message = $this->paymentValidationMessage()
            ?? $this->syncLineTotals()
            ?? $this->purchaseDateError()
            ?? $this->purchaseNoteError()
            ?? $this->purchasePaymentError();

        if (filled($message)) {
            Notification::make()
                ->title($message)
                ->danger()
                ->send();

            return;
        }

        $supplier = Supplier::query()->excludingDefault()->find($this->supplier_id);

        if ($supplier === null) {
            Notification::make()
                ->title(__('Please select supplier first'))
                ->danger()
                ->send();

            return;
        }

        try {
            $purchase = Purchase::record(
                supplier: $supplier,
                date: $this->normalizedPurchaseDate() ?? now()->toDateString(),
                lines: array_map(fn (array $line): array => [
                    'product_id' => (int) $line['product_id'],
                    'quantity_in_sub_units' => (int) $line['quantity_in_sub_units'],
                    'qty_in_text' => (string) $line['qty_in_text'],
                    'purchase_rate' => (float) $line['rate'],
                    'net_purchase_rate' => (float) $line['sub_total'],
                    'imeis' => array_values(array_map(
                        fn (mixed $imei): string => (string) $imei,
                        is_array($line['imeis'] ?? null) ? $line['imeis'] : [],
                    )),
                ], $this->lines),
                payments: $this->cashPayments(),
                walletPaid: $this->walletPayAmount(),
                note: blank($this->payment_note) ? null : trim($this->payment_note),
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title(__($exception->getMessage()))
                ->danger()
                ->send();

            return;
        }

        $this->lines = [];
        $this->product_id = null;
        $this->payment_note = '';
        $this->wallet_pay_amount = '';
        $this->use_supplier_wallet = false;
        $this->supplier_advance = 0.0;
        $this->payment_rows = [];
        $this->closePaymentModal();

        session()->flash(
            'purchase_saved',
            __('Purchase #:bill saved', ['bill' => $purchase->bill_no]),
        );

        $this->redirectRoute('a4-invoice.show', $purchase);
    }

    public function purchasePaymentError(): ?string
    {
        $payable = round($this->grandTotal(), 2);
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

        if (round(array_sum($seen) + $walletPaid, 2) > $payable) {
            return __('Pay amount cannot exceed total payable');
        }

        if ($walletPaid > $this->supplierAdvance()) {
            return __('Supplier wallet payment cannot exceed the advance');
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

    /**
     * @return array{paying_items: int, total_payable: float, due: float}
     */
    public function paymentSummary(): array
    {
        $total = $this->grandTotal();

        return [
            'paying_items' => count($this->lines),
            'total_payable' => $total,
            'due' => $this->showPaymentModal ? $this->paymentDueAmount() : $total,
        ];
    }

    public function syncLineTotals(): ?string
    {
        if (count($this->lines) > Purchase::MAX_PURCHASE_LINES) {
            return __('A purchase can include at most 50 products.');
        }

        $products = Product::query()
            ->whereIn('id', collect($this->lines)->pluck('product_id')->filter()->unique()->all())
            ->get()
            ->keyBy('id');

        foreach ($this->lines as $index => $line) {
            if (! is_array($line)) {
                return __('Please select product first');
            }

            $message = $this->applyProductToLine($this->lines[$index], $products);

            if ($message !== null) {
                return $message;
            }

            $this->normalizeLineQuantities($this->lines[$index]);

            $quantity = (int) $this->lines[$index]['quantity_in_sub_units'];
            $subTotal = (float) $this->lines[$index]['sub_total'];

            if ($quantity < 1 || $quantity > self::MAX_PURCHASE_QUANTITY) {
                return __('Enter a valid quantity');
            }

            if ($subTotal > self::MAX_PURCHASE_MONEY) {
                return __('Enter a valid amount');
            }
        }

        return null;
    }

    public function purchaseDateError(): ?string
    {
        $date = $this->normalizedPurchaseDate();

        if ($date === null) {
            return __('Enter a valid purchase date');
        }

        $this->purchase_date = $date;

        return null;
    }

    private function normalizedPurchaseDate(): ?string
    {
        $value = trim($this->purchase_date);

        foreach (['Y-m-d', 'Y-m-d H:i:s'] as $format) {
            $parsed = DateTimeImmutable::createFromFormat('!'.$format, $value);
            $errors = DateTimeImmutable::getLastErrors();

            if ($parsed === false || (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0))) {
                continue;
            }

            return $parsed->format('Y-m-d');
        }

        return null;
    }

    public function purchaseNoteError(): ?string
    {
        if (mb_strlen($this->payment_note) > 1000) {
            return __('Note is too long');
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $line
     * @param  Collection<int, Product>|null  $products
     */
    private function applyProductToLine(array &$line, ?Collection $products = null): ?string
    {
        $productId = $line['product_id'] ?? null;

        if (! is_numeric($productId) || (int) $productId < 1) {
            return __('Please select product first');
        }

        $product = $products?->get((int) $productId) ?? Product::query()->find((int) $productId);

        if ($product === null) {
            return __('Please select product first');
        }

        $rate = $this->paymentAmount($line['rate'] ?? 0);

        if ($rate === null) {
            return __('Enter a valid rate');
        }

        $hasImei = (bool) $product->has_imei;
        $imeis = $hasImei ? $this->sanitizedImeis($line['imeis'] ?? []) : [];

        $qtyMain = $hasImei
            ? count($imeis)
            : $this->quantityValue($line['qty_main'] ?? 0);
        $qtySub = $hasImei
            ? 0
            : $this->quantityValue($line['qty_sub'] ?? 0);

        if ($qtyMain === null || $qtySub === null) {
            return __('Enter a valid quantity');
        }

        $line['product_name'] = $product->product_name;
        $line['has_imei'] = $hasImei;
        $line['imeis'] = $imeis;
        $line['has_sub_unit'] = $hasImei ? false : $product->hasSubUnitStock();
        $line['main_unit_name'] = (string) $product->main_unit_name;
        $line['sub_unit_name'] = $hasImei ? null : $product->sub_unit_name;
        $line['related_by_value'] = $product->related_by_value !== null
            ? (int) $product->related_by_value
            : null;
        $line['rate'] = number_format($rate, 2, '.', '');
        $line['qty_main'] = $qtyMain;
        $line['qty_sub'] = $qtySub;

        if ($line['has_sub_unit']) {
            $factor = max(1, (int) $line['related_by_value']);
            $total = ($qtyMain * $factor) + $qtySub;

            if ($total > self::MAX_PURCHASE_QUANTITY) {
                return __('Enter a valid quantity');
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function sanitizedImeis(mixed $imeis): array
    {
        if (! is_array($imeis)) {
            return [];
        }

        $unique = [];
        $seen = [];

        foreach ($imeis as $imei) {
            if (! is_string($imei) && ! is_int($imei)) {
                continue;
            }

            $digits = preg_replace('/\D+/', '', (string) $imei) ?? '';

            if ($digits === '' || strlen($digits) > self::MAX_IMEI_LENGTH) {
                continue;
            }

            if (isset($seen[$digits])) {
                continue;
            }

            $seen[$digits] = true;
            $unique[] = $digits;

            if (count($unique) >= self::MAX_IMEI_TAGS) {
                break;
            }
        }

        return $unique;
    }

    private function paymentAmount(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_string($value)) {
            $value = trim($value);

            if ($value === '') {
                return 0.0;
            }
        }

        if (! is_int($value) && ! is_float($value) && ! is_numeric($value)) {
            return null;
        }

        $amount = round((float) $value, 2);

        if (! is_finite($amount) || $amount < 0 || $amount > self::MAX_PURCHASE_MONEY) {
            return null;
        }

        return $amount;
    }

    private function quantityValue(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_string($value)) {
            $value = trim($value);

            if ($value === '') {
                return 0;
            }

            if (! preg_match('/^\d+$/', $value)) {
                return null;
            }
        } elseif (is_float($value)) {
            if (! is_finite($value) || floor($value) !== $value) {
                return null;
            }
        } elseif (! is_int($value)) {
            return null;
        }

        $quantity = (int) $value;

        if ($quantity < 0 || $quantity > self::MAX_PURCHASE_QUANTITY) {
            return null;
        }

        return $quantity;
    }

    /**
     * @param  array{
     *     product_id: int,
     *     product_name: string,
     *     rate: string,
     *     has_sub_unit: bool,
     *     main_unit_name: string,
     *     sub_unit_name: ?string,
     *     related_by_value: ?int,
     *     qty_main: int,
     *     qty_sub: int,
     *     quantity_in_sub_units: int,
     *     qty_in_text: string,
     *     sub_total: string,
     *     has_imei?: bool,
     *     imeis?: list<string>,
     * }  $line
     */
    private function normalizeLineQuantities(array &$line): void
    {
        $line['rate'] = number_format(max(0, (float) ($line['rate'] ?? 0)), 2, '.', '');
        $line['has_imei'] = (bool) ($line['has_imei'] ?? false);
        $line['imeis'] = $line['has_imei'] ? $this->sanitizedImeis($line['imeis'] ?? []) : [];

        if ($line['has_imei']) {
            $line['has_sub_unit'] = false;
            $line['qty_main'] = count($line['imeis']);
            $line['qty_sub'] = 0;
        }

        $converter = app(StockInTextConverter::class);

        if ($line['has_sub_unit']) {
            $factor = max(1, (int) ($line['related_by_value'] ?? 1));
            $main = max(0, (int) ($line['qty_main'] ?? 0));
            $sub = max(0, (int) ($line['qty_sub'] ?? 0));
            $totalInSubUnits = ($main * $factor) + $sub;

            $line['qty_main'] = intdiv($totalInSubUnits, $factor);
            $line['qty_sub'] = $totalInSubUnits % $factor;
            $line['quantity_in_sub_units'] = $totalInSubUnits;
            $line['qty_in_text'] = $converter->fromMainAndSubQuantities(
                $line['qty_main'],
                $line['qty_sub'],
                $factor,
                $line['main_unit_name'],
                (string) $line['sub_unit_name'],
            );
        } else {
            $line['qty_main'] = max(0, (int) ($line['qty_main'] ?? 0));
            $line['qty_sub'] = 0;
            $line['quantity_in_sub_units'] = $line['qty_main'];
            $line['qty_in_text'] = $converter->fromMainUnitOnly(
                $line['qty_main'],
                $line['main_unit_name'],
            );
        }

        $line['sub_total'] = $this->lineSubTotalForLine($line);
    }

    /**
     * @param  array{
     *     rate: string,
     *     has_sub_unit: bool,
     *     related_by_value: ?int,
     *     qty_main: int,
     *     qty_sub: int,
     *     quantity_in_sub_units: int,
     * }  $line
     */
    private function lineSubTotalForLine(array $line): string
    {
        $rate = (float) $line['rate'];
        $quantityInSubUnits = $line['quantity_in_sub_units'];

        if ($line['has_sub_unit']) {
            $factor = max(1, (int) ($line['related_by_value'] ?? 1));

            return number_format(($rate * $quantityInSubUnits) / $factor, 2, '.', '');
        }

        return number_format($rate * $quantityInSubUnits, 2, '.', '');
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function createSupplier(array $raw): Supplier
    {
        return DB::transaction(function () use ($raw): Supplier {
            $supplier = Supplier::query()->create([
                'name' => $raw['name'],
                'email' => filled($raw['email'] ?? null) ? $raw['email'] : null,
                'phone' => filled($raw['phone'] ?? null) ? $raw['phone'] : null,
                'address' => filled($raw['address'] ?? null) ? $raw['address'] : null,
                'note' => filled($raw['note'] ?? null) ? $raw['note'] : null,
                'wallet_balance' => Supplier::walletBalance(
                    (float) ($raw['opening_receivable'] ?? 0),
                    (float) ($raw['opening_payable'] ?? 0),
                ),
                'is_default' => false,
            ]);

            $supplier->recordOpeningLedger();

            return $supplier;
        });
    }

    /**
     * @return array<int, string>
     */
    public static function searchSuppliers(?string $search): array
    {
        return Supplier::query()
            ->excludingDefault()
            ->when(
                filled($search),
                function (Builder $query) use ($search): void {
                    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

                    $query->where('name', 'like', "%{$escaped}%");
                },
            )
            ->orderBy('name')
            ->limit(50)
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function searchProducts(?string $search): array
    {
        return Product::query()
            ->when(
                filled($search),
                function (Builder $query) use ($search): void {
                    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

                    $query->where(function (Builder $nested) use ($escaped): void {
                        $nested
                            ->where('product_name', 'like', "%{$escaped}%")
                            ->orWhere('product_code', 'like', "%{$escaped}%");
                    });
                },
            )
            ->orderBy('product_name')
            ->limit(50)
            ->get()
            ->mapWithKeys(function (Product $product): array {
                $label = filled($product->product_code)
                    ? "{$product->product_name} · {$product->product_code}"
                    : $product->product_name;

                return [$product->id => $label];
            })
            ->all();
    }

    public function getTitle(): string|Htmlable
    {
        return __('Add purchase');
    }

    #[Unexposed]
    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('');
    }

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return $schema;
    }

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    View::make('filament.pages.add-purchase-lines-table')
                        ->schema([
                            Grid::make([
                                'default' => 1,
                                'md' => 12,
                            ])
                                ->schema([
                                    Select::make('supplier_id')
                                        ->label(__('Supplier'))
                                        ->placeholder(__('Select supplier'))
                                        ->native(false)
                                        ->required()
                                        ->columnSpan([
                                            'default' => 1,
                                            'md' => 6,
                                        ])
                                        ->searchable()
                                        ->searchDebounce(300)
                                        ->options(fn (): array => self::searchSuppliers(null))
                                        ->optionsLimit(50)
                                        ->searchPrompt(__('Type to search suppliers…'))
                                        ->getSearchResultsUsing(
                                            fn (?string $search): array => self::searchSuppliers($search),
                                        )
                                        ->getOptionLabelUsing(
                                            fn ($value): ?string => filled($value)
                                                ? Supplier::query()->find($value)?->name
                                                : null,
                                        )
                                        ->createOptionForm(fn (Schema $schema): Schema => SupplierForm::configure($schema, compact: true))
                                        ->createOptionUsing(function (Schema $schema): int {
                                            return self::createSupplier($schema->getRawState())->getKey();
                                        })
                                        ->createOptionAction(
                                            fn (Action $action): Action => $action
                                                ->label(__('Add Supplier'))
                                                ->icon(Heroicon::OutlinedPlus)
                                                ->button()
                                                ->authorize(fn (): bool => (bool) auth()->user()?->can('create', Supplier::class))
                                                ->modalHeading(__('Add Supplier'))
                                                ->modalWidth(Width::Medium),
                                        ),
                                    DatePicker::make('purchase_date')
                                        ->label(__('Purchase date'))
                                        ->native(false)
                                        ->columnSpan([
                                            'default' => 1,
                                            'md' => 6,
                                        ]),
                                ])
                                ->columnSpanFull(),
                            Grid::make([
                                'default' => 1,
                                'md' => 12,
                            ])
                                ->schema([
                                    Select::make('product_id')
                                        ->label(__('Product'))
                                        ->placeholder(__('Write product...'))
                                        ->native(false)
                                        ->dehydrated(false)
                                        ->live()
                                        ->afterStateUpdated(function (mixed $state, $livewire, Set $set): void {
                                            if (blank($state)) {
                                                return;
                                            }

                                            /** @var AddPurchase $livewire */
                                            $livewire->appendProductLine((int) $state);
                                            $set('product_id', null);
                                        })
                                        ->columnSpan([
                                            'default' => 1,
                                            'md' => 6,
                                        ])
                                        ->searchable()
                                        ->searchDebounce(300)
                                        ->options(fn (): array => self::searchProducts(null))
                                        ->optionsLimit(50)
                                        ->searchPrompt(__('Type to search products…'))
                                        ->getSearchResultsUsing(
                                            fn (?string $search): array => self::searchProducts($search),
                                        )
                                        ->getOptionLabelUsing(function ($value): ?string {
                                            if (blank($value)) {
                                                return null;
                                            }

                                            $product = Product::query()->find($value);

                                            if ($product === null) {
                                                return null;
                                            }

                                            return filled($product->product_code)
                                                ? "{$product->product_name} · {$product->product_code}"
                                                : $product->product_name;
                                        }),
                                ])
                                ->columnSpanFull(),
                        ])
                        ->columnSpanFull(),
                ])
                    ->id('add-purchase-form')
                    ->columnSpanFull(),
            ]);
    }
}
