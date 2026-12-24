<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImei;
use App\Models\Setting;
use App\Models\SmsRecord;
use App\Services\BulkSmsBdGateway;
use App\Services\OrderSmsTemplate;
use App\Services\SmsPartCounter;
use App\Services\StockInTextConverter;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\WithPagination;
use RuntimeException;
use UnitEnum;

class Pos extends Page
{
    use HasPageShield;
    use TranslatesNavigation;
    use WithPagination;

    private const PRODUCT_PAGE_SIZE = 12;

    protected static ?string $slug = 'pos';

    protected static ?string $navigationLabel = 'POS';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Sale & Purchase';

    protected static ?int $navigationSort = 1;

    public string $barcodeInput = '';

    public string $serialInput = '';

    public ?int $customer_id = null;

    public string $selectedCustomerName = '';

    public bool $showCustomerModal = false;

    public string $new_customer_name = '';

    public string $new_customer_email = '';

    public string $new_customer_phone = '';

    public string $new_customer_address = '';

    public string $new_customer_note = '';

    public string $new_customer_opening_receivable = '0';

    public string $new_customer_opening_payable = '0';

    public string $productSearch = '';

    public string $productCategoryId = '';

    public bool $showPaymentModal = false;

    public int $payment_item_count = 0;

    public float $payment_total_receivable = 0;

    public string $payment_discount = '0';

    public string $payment_note = '';

    public ?int $payment_account_id = null;

    /**
     * @var array<int, array{account_id: string, amount: string}>
     */
    public array $payment_rows = [];

    public string $wallet_pay_amount = '';

    public bool $use_customer_wallet = false;

    public float $customer_advance = 0.0;

    public bool $payment_customer_is_default = false;

    public bool $payment_customer_can_send_sms = false;

    public bool $send_order_sms = false;

    public string $pay_amount = '';

    public string $sale_date = '';

    /**
     * @var array<int, array{
     *     product_id: int,
     *     product_name: string,
     *     product_code: ?string,
     *     rate: string,
     *     has_sub_unit: bool,
     *     main_unit_name: string,
     *     sub_unit_name: ?string,
     *     related_by_value: ?int,
     *     available_stock: int,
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

    public function mount(): void
    {
        $defaultCustomer = Customer::query()
            ->where('is_default', true)
            ->first();

        $this->customer_id = $defaultCustomer?->id;
        $this->selectedCustomerName = $defaultCustomer?->name ?? '';
        $this->sale_date = now()->toDateString();
    }

    /**
     * @return array<int, string>
     */
    public static function searchCustomers(?string $search = null): array
    {
        $search = trim((string) $search);

        return Customer::query()
            ->excludingDefault()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

                $query->where('name', 'like', "%{$escaped}%");
            })
            ->orderBy('name')
            ->limit(20)
            ->pluck('name', 'id')
            ->all();
    }

    public function openCustomerModal(): void
    {
        $this->resetCustomerForm();
        $this->resetValidation();
        $this->showCustomerModal = true;
    }

    public function closeCustomerModal(): void
    {
        $this->showCustomerModal = false;
        $this->resetCustomerForm();
        $this->resetValidation();
    }

    public function saveCustomer(): void
    {
        try {
            $validated = $this->validate([
                'new_customer_name' => ['required', 'string', 'max:255'],
                'new_customer_email' => ['nullable', 'email', 'max:255'],
                'new_customer_phone' => ['nullable', 'string', 'max:255'],
                'new_customer_address' => ['nullable', 'string', 'max:2000'],
                'new_customer_note' => ['nullable', 'string', 'max:2000'],
                'new_customer_opening_receivable' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
                'new_customer_opening_payable' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            ]);
        } catch (ValidationException $exception) {
            $this->showCustomerModal = true;

            throw $exception;
        }

        $customer = DB::transaction(function () use ($validated): Customer {
            $customer = Customer::query()->create([
                'name' => $validated['new_customer_name'],
                'email' => filled($validated['new_customer_email'] ?? null) ? $validated['new_customer_email'] : null,
                'phone' => filled($validated['new_customer_phone'] ?? null) ? $validated['new_customer_phone'] : null,
                'address' => filled($validated['new_customer_address'] ?? null) ? $validated['new_customer_address'] : null,
                'note' => filled($validated['new_customer_note'] ?? null) ? $validated['new_customer_note'] : null,
                'wallet_balance' => Customer::walletBalance(
                    (float) ($validated['new_customer_opening_receivable'] ?? 0),
                    (float) ($validated['new_customer_opening_payable'] ?? 0),
                ),
                'is_default' => false,
            ]);

            $customer->recordOpeningLedger();

            return $customer;
        });

        $this->customer_id = $customer->id;
        $this->selectedCustomerName = $customer->name;
        $this->showCustomerModal = false;
        $this->resetCustomerForm();
    }

    private function resetCustomerForm(): void
    {
        $this->new_customer_name = '';
        $this->new_customer_email = '';
        $this->new_customer_phone = '';
        $this->new_customer_address = '';
        $this->new_customer_note = '';
        $this->new_customer_opening_receivable = '0';
        $this->new_customer_opening_payable = '0';
    }

    public function getTitle(): string|Htmlable
    {
        return '';
    }

    public function appendProductLineByCode(string $code): void
    {
        $code = preg_replace('/\s+/', '', trim($code));

        if (blank($code)) {
            return;
        }

        $productCode = $code;

        if (strlen($productCode) < Product::PRODUCT_CODE_LENGTH) {
            $productCode = str_pad($productCode, Product::PRODUCT_CODE_LENGTH, '0', STR_PAD_LEFT);
        }

        $product = Product::query()->where('product_code', $productCode)->first();

        if ($product !== null) {
            $this->barcodeInput = '';
            $this->appendProductLine($product->id);

            return;
        }

        $row = ProductImei::query()->where('imei', $code)->first();

        if ($row === null) {
            Notification::make()
                ->title(__('Product not found'))
                ->danger()
                ->send();

            return;
        }

        if (! $this->appendUnsoldImei($row)) {
            return;
        }

        $this->barcodeInput = '';
    }

    public function appendProductLineBySerial(string $serial): void
    {
        $serial = preg_replace('/\s+/', '', trim($serial));

        if (blank($serial)) {
            return;
        }

        $row = ProductImei::query()->where('imei', $serial)->first();

        if ($row === null) {
            Notification::make()
                ->title(__('This IMEI is not in stock'))
                ->danger()
                ->send();

            return;
        }

        if (! $this->appendUnsoldImei($row)) {
            return;
        }

        $this->serialInput = '';
    }

    private function appendUnsoldImei(ProductImei $row): bool
    {
        if ($row->is_sold) {
            Notification::make()
                ->title(__('This IMEI is already sold'))
                ->danger()
                ->send();

            return false;
        }

        if ($row->damage_id !== null) {
            Notification::make()
                ->title(__('This IMEI is not in stock'))
                ->danger()
                ->send();

            return false;
        }

        $this->appendProductLine((int) $row->product_id);
        $this->addImeiToProductLine((int) $row->product_id, (string) $row->imei);

        return true;
    }

    /**
     * @return list<array{id: int, label: string}>
     */
    public function searchProducts(string $search): array
    {
        $search = trim($search);

        if ($search === '') {
            return [];
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

        return Product::query()
            ->where(function (Builder $query) use ($escaped): void {
                $query
                    ->where('product_name', 'like', "%{$escaped}%")
                    ->orWhere('product_code', 'like', "%{$escaped}%");
            })
            ->orderBy('product_name')
            ->limit(30)
            ->get()
            ->map(function (Product $product): array {
                $label = filled($product->product_code)
                    ? "{$product->product_name} · {$product->product_code}"
                    : $product->product_name;

                return [
                    'id' => $product->id,
                    'label' => $label,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    public function productCategories(): array
    {
        return Category::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
            ])
            ->all();
    }

    public function updatedProductSearch(): void
    {
        $this->resetPage();
    }

    public function updatedProductCategoryId(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, array{
     *     id: int,
     *     name: string,
     *     code: ?string,
     *     category_id: int|null,
     *     price: string,
     *     stock: string,
     *     image_url: string,
     * }>
     */
    public function productCards(): LengthAwarePaginator
    {
        $search = trim($this->productSearch);

        return Product::query()
            ->with('inventory')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

                $query->where(function (Builder $query) use ($escaped): void {
                    $query
                        ->where('product_name', 'like', "%{$escaped}%")
                        ->orWhere('product_code', 'like', "%{$escaped}%");
                });
            })
            ->when($this->productCategoryId !== '', function (Builder $query): void {
                $query->where('category_id', $this->productCategoryId);
            })
            ->orderBy('product_name')
            ->paginate(perPage: self::PRODUCT_PAGE_SIZE, page: $this->getPage())
            ->through(function (Product $product): array {
                $stock = $product->inventory?->available_stock_in_text;

                if (blank($stock)) {
                    $stock = '0 '.$product->main_unit_name;
                }

                return [
                    'id' => $product->id,
                    'name' => $product->product_name,
                    'code' => $product->product_code,
                    'category_id' => $product->category_id,
                    'price' => number_format((float) $product->sale_price, 2, '.', ''),
                    'stock' => trim($stock),
                    'image_url' => $this->productImageUrl($product->product_image),
                ];
            });
    }

    private function productImageUrl(?string $path): string
    {
        if (blank($path)) {
            return asset('images/404-product.jpg');
        }

        return Storage::disk('public')->url($path);
    }

    public function appendProductLine(int $productId): void
    {
        $product = Product::query()->with('inventory')->find($productId);

        if ($product === null) {
            return;
        }

        $availableStock = (int) ($product->inventory?->available_stock ?? 0);

        if ($availableStock <= 0) {
            Notification::make()
                ->title(__('You have 0 stock.'))
                ->danger()
                ->send();

            return;
        }

        foreach ($this->lines as $index => $line) {
            if ($line['product_id'] === $productId) {
                if (! empty($line['has_imei'])) {
                    $this->imeiFocusIndex = $index;

                    return;
                }

                $current = (int) ($this->lines[$index]['quantity_in_sub_units'] ?? 0);

                if ($current >= $availableStock) {
                    $this->lines[$index]['available_stock'] = $availableStock;
                    $this->normalizeLineQuantities($this->lines[$index]);

                    return;
                }

                $this->lines[$index]['available_stock'] = $availableStock;
                $this->lines[$index]['qty_main']++;
                $this->normalizeLineQuantities($this->lines[$index]);

                return;
            }
        }

        if (count($this->lines) >= Order::MAX_SALE_LINES) {
            Notification::make()
                ->title(__('A sale can include at most 50 products.'))
                ->danger()
                ->send();

            return;
        }

        $rate = number_format((float) $product->sale_price, 2, '.', '');
        $hasImei = (bool) $product->has_imei;

        $line = [
            'product_id' => $productId,
            'product_name' => $product->product_name,
            'product_code' => $product->product_code,
            'rate' => $rate,
            'has_sub_unit' => $hasImei ? false : $product->hasSubUnitStock(),
            'main_unit_name' => $product->main_unit_name,
            'sub_unit_name' => $hasImei ? null : $product->sub_unit_name,
            'related_by_value' => $product->related_by_value !== null
                ? (int) $product->related_by_value
                : null,
            'available_stock' => $availableStock,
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

    private function addImeiToProductLine(int $productId, string $imei): void
    {
        foreach ($this->lines as $index => $line) {
            if ((int) $line['product_id'] !== $productId) {
                continue;
            }

            $imeis = is_array($line['imeis'] ?? null) ? $line['imeis'] : [];

            if (in_array($imei, $imeis, true)) {
                $this->imeiFocusIndex = $index;

                return;
            }

            if (count($imeis) >= ProductImei::MAX_PER_LINE) {
                Notification::make()
                    ->title(__('A line can include at most 500 IMEIs'))
                    ->danger()
                    ->send();

                return;
            }

            if (count($imeis) >= (int) ($line['available_stock'] ?? 0)) {
                Notification::make()
                    ->title(__('Sale quantity exceeds available stock.'))
                    ->danger()
                    ->send();

                return;
            }

            $imeis[] = $imei;
            $this->lines[$index]['imeis'] = $imeis;
            $this->normalizeLineQuantities($this->lines[$index]);
            $this->imeiFocusIndex = $index;

            return;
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

    public function syncLineTotals(): ?string
    {
        if (count($this->lines) > Order::MAX_SALE_LINES) {
            return __('A sale can include at most 50 products.');
        }

        foreach ($this->lines as $index => $line) {
            if (! is_array($line)) {
                return __('Please select product first');
            }

            $message = $this->applyImeiLine($this->lines[$index])
                ?? $this->lineInputError($this->lines[$index]);

            if ($message !== null) {
                return $message;
            }

            $this->normalizeLineQuantities($this->lines[$index]);
        }

        return $this->imeiStockError();
    }

    public function grandTotal(): float
    {
        return (float) array_sum(array_map(
            fn (array $line): float => (float) $line['sub_total'],
            $this->lines,
        ));
    }

    public function attemptPayment(): void
    {
        if ($this->lines === []) {
            Notification::make()
                ->title(__('Please select product first'))
                ->danger()
                ->send();

            return;
        }

        $message = $this->syncLineTotals();

        if ($message !== null) {
            Notification::make()
                ->title($message)
                ->danger()
                ->send();

            return;
        }

        $this->payment_item_count = count($this->lines);
        $this->payment_total_receivable = round($this->grandTotal(), 2);
        $this->payment_discount = '0';
        $this->payment_note = '';
        $this->pay_amount = '';
        $this->use_customer_wallet = false;
        $this->wallet_pay_amount = '';
        $this->send_order_sms = false;
        $this->customer_advance = $this->customerAdvance();
        $customer = Customer::query()->find($this->customer_id);
        $this->payment_customer_is_default = (bool) ($customer?->is_default);
        $this->payment_customer_can_send_sms = $customer !== null
            && ! $customer->is_default
            && filled($customer->phone);
        $accountId = Account::query()->enabled()->orderBy('name')->value('id');
        $this->payment_account_id = $accountId !== null ? (int) $accountId : null;
        $this->payment_rows = [[
            'account_id' => $accountId !== null ? (string) $accountId : '',
            'amount' => '',
        ]];
        $this->showPaymentModal = true;
    }

    public function closePaymentModal(): void
    {
        $this->showPaymentModal = false;
    }

    /**
     * @return array<int, string>
     */
    public function paymentAccountOptions(): array
    {
        return Account::selectableOptions();
    }

    public function receivableAfterDiscount(): float
    {
        $discount = $this->discountAmount() ?? 0;

        return round(max(0, $this->payment_total_receivable - $discount), 2);
    }

    private function discountAmount(): ?float
    {
        $raw = trim($this->payment_discount);

        if ($raw === '') {
            return 0.0;
        }

        $isPercent = str_ends_with($raw, '%');
        $numeric = $isPercent ? trim(substr($raw, 0, -1)) : $raw;

        if (! is_numeric($numeric)) {
            return null;
        }

        $value = (float) $numeric;
        $total = $this->payment_total_receivable;

        if ($value < 0) {
            return null;
        }

        if ($isPercent) {
            if ($value > 100) {
                return null;
            }

            return round($total * $value / 100, 2);
        }

        return round(min($value, $total), 2);
    }

    public function paymentBalance(): float
    {
        $paid = max(0, (float) $this->pay_amount);

        return round($paid - $this->receivableAfterDiscount(), 2);
    }

    public function applyFullPayment(): void
    {
        $this->pay_amount = number_format($this->receivableAfterDiscount(), 2, '.', '');
    }

    public function submitOrder(
        BulkSmsBdGateway $gateway,
        mixed $discount = null,
        mixed $payAmount = null,
        ?array $paymentRows = null,
        ?string $walletPayAmount = null,
        ?bool $useCustomerWallet = null,
        ?bool $sendOrderSms = null,
    ): void {
        if ($discount !== null) {
            $this->payment_discount = (string) $discount;
        }

        if ($payAmount !== null) {
            $this->pay_amount = (string) $payAmount;
        }

        if (is_array($paymentRows)) {
            $this->payment_rows = array_values($paymentRows);
        }

        if ($useCustomerWallet !== null) {
            $this->use_customer_wallet = $useCustomerWallet;
        }

        if ($walletPayAmount !== null) {
            $this->wallet_pay_amount = $walletPayAmount;
        }

        if ($sendOrderSms !== null) {
            $this->send_order_sms = $sendOrderSms;
        }

        if (! $this->payment_customer_can_send_sms) {
            $this->send_order_sms = false;
        }

        if (! $this->use_customer_wallet) {
            $this->wallet_pay_amount = '';
        }

        if ($this->discountAmount() === null) {
            Notification::make()
                ->title(__('Enter a discount amount such as 50, or a percent such as 50%.'))
                ->danger()
                ->send();

            return;
        }

        $message = $this->paymentRowsError();

        if ($message !== null) {
            Notification::make()
                ->title($message)
                ->danger()
                ->send();

            return;
        }

        $customer = Customer::query()->find($this->customer_id);

        if ($customer === null) {
            Notification::make()
                ->title(__('Please select a customer'))
                ->danger()
                ->send();

            return;
        }

        $message = $this->syncLineTotals();

        if ($message !== null) {
            Notification::make()
                ->title($message)
                ->danger()
                ->send();

            return;
        }

        if ($this->lines === []) {
            Notification::make()
                ->title(__('Please select product first'))
                ->danger()
                ->send();

            return;
        }

        $note = trim($this->payment_note);
        $discount = $this->parsedDiscount();

        if ($this->send_order_sms) {
            $setting = Setting::current();
            $draftOrder = $this->draftOrderForSmsPreflight();
            $preflightBody = OrderSmsTemplate::renderForOrder($draftOrder, $customer, $setting);
            $preflightError = $this->preflightOrderSms($preflightBody, (string) $customer->phone, $gateway);

            if ($preflightError !== null) {
                Notification::make()
                    ->title($preflightError)
                    ->danger()
                    ->send();

                return;
            }
        }

        try {
            $order = Order::record(
                customer: $customer,
                date: $this->sale_date,
                lines: array_map(fn (array $line): array => [
                    'product_id' => (int) $line['product_id'],
                    'main_sub_qty' => (int) $line['quantity_in_sub_units'],
                    'qty_in_text' => (string) $line['qty_in_text'],
                    'price' => (float) $line['rate'],
                    'net_amount' => (float) $line['sub_total'],
                    'imeis' => array_values(array_map(
                        fn (mixed $imei): string => (string) $imei,
                        is_array($line['imeis'] ?? null) ? $line['imeis'] : [],
                    )),
                ], $this->lines),
                payments: $this->cashPayments(),
                walletPaid: $this->walletPayAmount(),
                discount: $discount['value'],
                isFlatDiscount: $discount['is_flat'],
                discountAmount: $discount['amount'],
                note: $note === '' ? null : $note,
            );
        } catch (InvalidArgumentException|RuntimeException $exception) {
            Notification::make()
                ->title(__($exception->getMessage()))
                ->danger()
                ->send();

            return;
        }

        $smsFailureMessage = null;

        if ($this->send_order_sms) {
            $setting = Setting::current();
            $smsBody = OrderSmsTemplate::renderForOrder($order, $customer, $setting);

            try {
                $this->deliverOrderSms($customer, $smsBody, $gateway);
            } catch (InvalidArgumentException|RuntimeException $exception) {
                $smsFailureMessage = __($exception->getMessage());
            }
        }

        $this->lines = [];
        $this->payment_discount = '0';
        $this->payment_note = '';
        $this->payment_rows = [];
        $this->wallet_pay_amount = '';
        $this->use_customer_wallet = false;
        $this->send_order_sms = false;
        $this->pay_amount = '';
        $this->closePaymentModal();

        session()->flash(
            'sale_saved',
            __('Sale #:invoice saved', ['invoice' => $order->invoice_no]),
        );

        if ($smsFailureMessage !== null) {
            session()->flash(
                'sale_sms_not_sent',
                __('SMS not sent because :reason.', ['reason' => $smsFailureMessage]),
            );
        }

        $this->redirectRoute('sale-invoice.show', $order);
    }

    public function customerAdvance(): float
    {
        if ($this->customer_id === null) {
            return 0.0;
        }

        $balance = (float) Customer::query()->whereKey($this->customer_id)->value('wallet_balance');

        return round(max(0, -$balance), 2);
    }

    private function paymentRowsError(): ?string
    {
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

        if (round(array_sum($seen) + $walletPaid, 2) > $this->receivableAfterDiscount()) {
            return __('Pay amount cannot exceed the amount due');
        }

        if ($walletPaid > $this->customerAdvance()) {
            return __('Customer wallet payment cannot exceed the advance');
        }

        $receivable = $this->receivableAfterDiscount();
        $paid = round(array_sum($seen) + $walletPaid, 2);

        if (round($receivable - $paid, 2) > 0 && $this->payment_customer_is_default) {
            return __('Walk-in customer does not support due.');
        }

        return null;
    }

    private function paymentAmount(mixed $amount): ?float
    {
        if ($amount === null || $amount === '') {
            return 0.0;
        }

        if (! is_numeric($amount)) {
            return null;
        }

        $value = round((float) $amount, 2);

        if ($value < 0 || $value > 9999999999.99) {
            return null;
        }

        return $value;
    }

    private function walletPayAmount(): float
    {
        if (! $this->use_customer_wallet) {
            return 0.0;
        }

        return round(max(0, (float) $this->wallet_pay_amount), 2);
    }

    /**
     * @return array{value: ?float, is_flat: ?bool, amount: float}
     */
    private function parsedDiscount(): array
    {
        $raw = trim($this->payment_discount);
        $amount = $this->discountAmount() ?? 0.0;

        if ($raw === '') {
            return [
                'value' => null,
                'is_flat' => null,
                'amount' => $amount,
            ];
        }

        $isPercent = str_ends_with($raw, '%');
        $numeric = $isPercent ? trim(substr($raw, 0, -1)) : $raw;

        return [
            'value' => (float) $numeric,
            'is_flat' => ! $isPercent,
            'amount' => $amount,
        ];
    }

    /**
     * @return array<int, array{account_id: int, amount: float}>
     */
    private function draftOrderForSmsPreflight(): Order
    {
        $receivable = $this->receivableAfterDiscount();
        $paid = round(
            array_sum(array_map(
                fn (array $payment): float => $payment['amount'],
                $this->cashPayments(),
            )) + $this->walletPayAmount(),
            2,
        );
        $due = round(max(0, $receivable - $paid), 2);

        $order = new Order;
        $order->date = $this->sale_date;
        $order->invoice_no = 0;
        $order->receivable = $receivable;
        $order->paid = $paid;
        $order->due = $due;

        return $order;
    }

    private function preflightOrderSms(string $body, string $phone, BulkSmsBdGateway $gateway): ?string
    {
        $body = trim($body);

        if ($body === '') {
            return __('Order SMS template is empty. Configure it in Settings.');
        }

        if (SmsPartCounter::containsEmoji($body)) {
            return __('Emojis are not allowed in the order SMS template.');
        }

        try {
            $gateway->ensureConfigured();
        } catch (RuntimeException $exception) {
            return __($exception->getMessage());
        }

        try {
            BulkSmsBdGateway::commaSeparatedNumbers([$phone]);
        } catch (InvalidArgumentException $exception) {
            return __($exception->getMessage());
        }

        return null;
    }

    private function deliverOrderSms(Customer $customer, string $body, BulkSmsBdGateway $gateway): void
    {
        $number = BulkSmsBdGateway::commaSeparatedNumbers([(string) $customer->phone]);
        $credits = SmsPartCounter::partsForMessage($body);

        DB::transaction(function () use ($gateway, $number, $body, $credits, $customer): void {
            $setting = Setting::query()->lockForUpdate()->first();

            if ($setting === null) {
                $setting = Setting::current();
                $setting = Setting::query()->lockForUpdate()->findOrFail($setting->id);
            }

            if ((int) $setting->sms_count < $credits) {
                throw new RuntimeException(__('Not enough SMS balance.'));
            }

            $response = $gateway->send($number, $body);

            if (! $gateway->successful($response)) {
                throw new RuntimeException($gateway->failureMessage($response));
            }

            $setting->sms_count = (int) $setting->sms_count - $credits;
            $setting->save();

            SmsRecord::query()->create([
                'customer_id' => $customer->id,
                'body' => $body,
            ]);
        });
    }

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
     * @param  array<string, mixed>  $line
     */
    private function lineInputError(array $line): ?string
    {
        $rate = $line['rate'] ?? null;

        if (is_string($rate)) {
            $rate = trim($rate);
        }

        if (! is_numeric($rate)) {
            return __('Enter a valid amount');
        }

        $rate = (float) $rate;

        if (! is_finite($rate) || $rate < 0 || $rate > 9999999999.99) {
            return __('Enter a valid amount');
        }

        $hasSubUnit = (bool) ($line['has_sub_unit'] ?? false);
        $main = max(0, (int) ($line['qty_main'] ?? 0));
        $sub = $hasSubUnit ? max(0, (int) ($line['qty_sub'] ?? 0)) : 0;
        $factor = max(1, (int) ($line['related_by_value'] ?? 1));
        $quantity = $hasSubUnit ? ($main * $factor) + $sub : $main;

        if ($quantity < 1 || $quantity > 999_999) {
            return __('Enter a valid quantity');
        }

        if ($quantity > (int) ($line['available_stock'] ?? 0)) {
            return __('Sale quantity exceeds available stock.');
        }

        $net = $hasSubUnit
            ? ($rate * $quantity) / $factor
            : $rate * $quantity;

        if ($net > 9999999999.99) {
            return __('Enter a valid amount');
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private function applyImeiLine(array &$line): ?string
    {
        $productId = (int) ($line['product_id'] ?? 0);
        $product = $productId > 0 ? Product::query()->find($productId) : null;

        if ($product === null) {
            return __('Please select product first');
        }

        $line['has_imei'] = (bool) $product->has_imei;
        $line['imeis'] = $line['has_imei'] ? $this->sanitizedImeis($line['imeis'] ?? []) : [];

        if ($line['has_imei']) {
            $line['has_sub_unit'] = false;
            $line['qty_main'] = count($line['imeis']);
            $line['qty_sub'] = 0;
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

            if ($digits === '' || strlen($digits) > ProductImei::MAX_LENGTH) {
                continue;
            }

            if (isset($seen[$digits])) {
                continue;
            }

            $seen[$digits] = true;
            $unique[] = $digits;

            if (count($unique) >= ProductImei::MAX_PER_LINE) {
                break;
            }
        }

        return $unique;
    }

    private function imeiStockError(): ?string
    {
        $wanted = [];

        foreach ($this->lines as $line) {
            if (empty($line['has_imei'])) {
                continue;
            }

            foreach ($line['imeis'] ?? [] as $imei) {
                $wanted[(string) $imei] = (int) $line['product_id'];
            }
        }

        if ($wanted === []) {
            return null;
        }

        $rows = collect();

        foreach (array_chunk(array_keys($wanted), ProductImei::MAX_PER_LINE) as $chunk) {
            $rows = $rows->merge(ProductImei::query()->whereIn('imei', $chunk)->get());
        }

        $rows = $rows->keyBy('imei');

        foreach ($wanted as $imei => $productId) {
            $row = $rows->get($imei);

            if ($row === null || (int) $row->product_id !== $productId || $row->damage_id !== null) {
                return __('This IMEI is not in stock');
            }

            if ($row->is_sold) {
                return __('This IMEI is already sold');
            }
        }

        return null;
    }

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
            $quantity = max(0, (int) ($line['qty_main'] ?? 0));

            $line['qty_main'] = $quantity;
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

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.pages.pos')
                    ->schema([
                        Select::make('customer_id')
                            ->hiddenLabel()
                            ->placeholder(__('Search customer...'))
                            ->native(false)
                            ->searchable()
                            ->searchDebounce(300)
                            ->options(fn (): array => self::searchCustomers(null))
                            ->optionsLimit(20)
                            ->searchPrompt(__('Type to search customers…'))
                            ->getSearchResultsUsing(
                                fn (?string $search): array => self::searchCustomers($search),
                            )
                            ->getOptionLabelUsing(
                                fn ($value): ?string => filled($value)
                                    ? Customer::query()->find($value)?->name
                                    : null,
                            )
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set): void {
                                if (blank($state)) {
                                    $default = Customer::query()->where('is_default', true)->first();
                                    $set('customer_id', $default?->id);
                                    $this->selectedCustomerName = $default?->name ?? '';

                                    return;
                                }

                                $this->selectedCustomerName = (string) (Customer::query()->whereKey($state)->value('name') ?? '');
                            }),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
