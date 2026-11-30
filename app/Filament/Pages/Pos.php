<?php

namespace App\Filament\Pages;

use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Services\StockInTextConverter;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\WithPagination;
use UnitEnum;

class Pos extends Page
{
    use WithPagination;

    private const PRODUCT_PAGE_SIZE = 12;

    protected static ?string $slug = 'pos';

    protected static ?string $navigationLabel = 'POS';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Sale & Purchase';

    protected static ?int $navigationSort = 1;

    public string $barcodeInput = '';

    public ?int $customer_id = null;

    public string $selectedCustomerName = '';

    public bool $showCustomerModal = false;

    public string $new_customer_name = '';

    public string $new_customer_email = '';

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

    public string $pay_amount = '';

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
     * }>
     */
    public array $lines = [];

    public function mount(): void
    {
        $defaultCustomer = Customer::query()
            ->where('is_default', true)
            ->first();

        $this->customer_id = $defaultCustomer?->id;
        $this->selectedCustomerName = $defaultCustomer?->name ?? '';
    }

    /**
     * @return list<array{id: int, label: string}>
     */
    public function searchCustomers(?string $search = null): array
    {
        $search = trim((string) $search);

        $customers = Customer::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

                $query->where('name', 'like', "%{$escaped}%");
            })
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->limit(20)
            ->get();

        return $customers
            ->map(fn (Customer $customer): array => [
                'id' => $customer->id,
                'label' => $customer->name,
            ])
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
                'new_customer_address' => ['nullable', 'string', 'max:2000'],
                'new_customer_note' => ['nullable', 'string', 'max:2000'],
                'new_customer_opening_receivable' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
                'new_customer_opening_payable' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            ]);
        } catch (ValidationException $exception) {
            $this->showCustomerModal = true;

            throw $exception;
        }

        $customer = Customer::query()->create([
            'name' => $validated['new_customer_name'],
            'email' => filled($validated['new_customer_email'] ?? null) ? $validated['new_customer_email'] : null,
            'address' => filled($validated['new_customer_address'] ?? null) ? $validated['new_customer_address'] : null,
            'note' => filled($validated['new_customer_note'] ?? null) ? $validated['new_customer_note'] : null,
            'wallet_balance' => Customer::walletBalance(
                (float) ($validated['new_customer_opening_receivable'] ?? 0),
                (float) ($validated['new_customer_opening_payable'] ?? 0),
            ),
            'is_default' => false,
        ]);

        $this->customer_id = $customer->id;
        $this->selectedCustomerName = $customer->name;
        $this->showCustomerModal = false;
        $this->resetCustomerForm();

        $this->dispatch('pos-customer-selected', name: $customer->name);
    }

    private function resetCustomerForm(): void
    {
        $this->new_customer_name = '';
        $this->new_customer_email = '';
        $this->new_customer_address = '';
        $this->new_customer_note = '';
        $this->new_customer_opening_receivable = '0';
        $this->new_customer_opening_payable = '0';
    }

    public function getTitle(): string|Htmlable
    {
        return __('Point of Sale');
    }

    public function appendProductLineByCode(string $code): void
    {
        $code = preg_replace('/\s+/', '', trim($code));

        if (blank($code)) {
            return;
        }

        if (strlen($code) < Product::PRODUCT_CODE_LENGTH) {
            $code = str_pad($code, Product::PRODUCT_CODE_LENGTH, '0', STR_PAD_LEFT);
        }

        $product = Product::query()->where('product_code', $code)->first();

        if ($product === null) {
            Notification::make()
                ->title(__('Product not found'))
                ->danger()
                ->send();

            return;
        }

        $this->barcodeInput = '';
        $this->appendProductLine($product->id);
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

        $rate = number_format((float) $product->sale_price, 2, '.', '');

        $line = [
            'product_id' => $productId,
            'product_name' => $product->product_name,
            'product_code' => $product->product_code,
            'rate' => $rate,
            'has_sub_unit' => $product->hasSubUnitStock(),
            'main_unit_name' => $product->main_unit_name,
            'sub_unit_name' => $product->sub_unit_name,
            'related_by_value' => $product->related_by_value !== null
                ? (int) $product->related_by_value
                : null,
            'available_stock' => $availableStock,
            'qty_main' => 1,
            'qty_sub' => 0,
            'quantity_in_sub_units' => 0,
            'qty_in_text' => '',
            'sub_total' => '0.00',
        ];

        $this->normalizeLineQuantities($line);
        $this->lines[] = $line;
    }

    public function removeLine(int $index): void
    {
        if (! array_key_exists($index, $this->lines)) {
            return;
        }

        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    public function syncLineTotals(): void
    {
        foreach ($this->lines as $index => $line) {
            $this->normalizeLineQuantities($this->lines[$index]);
        }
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

        $this->syncLineTotals();
        $this->payment_item_count = count($this->lines);
        $this->payment_total_receivable = round($this->grandTotal(), 2);
        $this->payment_discount = '0';
        $this->payment_note = '';
        $this->pay_amount = '';
        $accountId = Account::query()->orderBy('name')->value('id');
        $this->payment_account_id = $accountId !== null ? (int) $accountId : null;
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
        return Account::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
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

    public function submitOrder(mixed $discount = null, mixed $payAmount = null): void
    {
        if ($discount !== null) {
            $this->payment_discount = (string) $discount;
        }

        if ($payAmount !== null) {
            $this->pay_amount = (string) $payAmount;
        }

        if ($this->discountAmount() === null) {
            Notification::make()
                ->title(__('Enter a discount amount such as 50, or a percent such as 50%.'))
                ->danger()
                ->send();

            return;
        }

        if ($this->pay_amount !== '' && (! is_numeric($this->pay_amount) || (float) $this->pay_amount < 0)) {
            Notification::make()
                ->title(__('Pay amount cannot be negative.'))
                ->danger()
                ->send();

            return;
        }

        if (blank($this->payment_account_id) || ! Account::query()->whereKey($this->payment_account_id)->exists()) {
            Notification::make()
                ->title(__('Please select a transaction account'))
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title(__('Sale save will be added in the next step'))
            ->success()
            ->send();

        $this->closePaymentModal();
    }

    /**
     * @param  array{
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
     * }  $line
     */
    private function normalizeLineQuantities(array &$line): void
    {
        $line['rate'] = number_format(max(0, (float) ($line['rate'] ?? 0)), 2, '.', '');

        $converter = app(StockInTextConverter::class);
        $availableStock = max(0, (int) ($line['available_stock'] ?? 0));

        if ($line['has_sub_unit']) {
            $factor = max(1, (int) ($line['related_by_value'] ?? 1));
            $main = max(0, (int) ($line['qty_main'] ?? 0));
            $sub = max(0, (int) ($line['qty_sub'] ?? 0));
            $totalInSubUnits = ($main * $factor) + $sub;

            if ($availableStock > 0 && $totalInSubUnits > $availableStock) {
                $totalInSubUnits = $availableStock;
            }

            if ($totalInSubUnits < 1 && $availableStock > 0) {
                $totalInSubUnits = 1;
            }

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

            if ($availableStock > 0) {
                $quantity = min(max(1, $quantity), $availableStock);
            }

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
                    ->columnSpanFull(),
            ]);
    }
}
