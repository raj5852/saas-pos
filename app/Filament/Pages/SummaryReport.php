<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Product;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use UnitEnum;

class SummaryReport extends Page
{
    use HasPageShield;
    use TranslatesNavigation;

    protected static ?string $slug = 'summary-report';

    protected static ?string $navigationLabel = 'Summary Report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.summary-report';

    /** @var string Month in `Y-m` format (e.g. `2026-01`). */
    #[Url(as: 'start_month')]
    public string $startMonth = '';

    /** @var string Month in `Y-m` format (e.g. `2026-12`). */
    #[Url(as: 'end_month')]
    public string $endMonth = '';

    public function mount(): void
    {
        $this->startMonth = self::normalizeMonthInput($this->startMonth)
            ?? now()->copy()->startOfYear()->format('Y-m');

        $this->endMonth = self::normalizeMonthInput($this->endMonth)
            ?? now()->copy()->endOfYear()->format('Y-m');
    }

    public function getTitle(): string|Htmlable
    {
        $range = $this->resolvedRange();

        if ($range === null) {
            return __('Summary Report');
        }

        [$start, $end] = $range;
        $startLabel = Carbon::parse($start)->translatedFormat('F Y');
        $endLabel = Carbon::parse($end)->translatedFormat('F Y');

        if ($startLabel === $endLabel) {
            return __('Summary Report').' ('.$startLabel.')';
        }

        return __('Summary Report').' ('.$startLabel.' – '.$endLabel.')';
    }

    public function updatedStartMonth(): void
    {
        $normalized = self::normalizeMonthInput($this->startMonth);

        if ($normalized !== null) {
            $this->startMonth = $normalized;
        }

        $this->validateMonthRange();
    }

    public function updatedEndMonth(): void
    {
        $normalized = self::normalizeMonthInput($this->endMonth);

        if ($normalized !== null) {
            $this->endMonth = $normalized;
        }

        $this->validateMonthRange();
    }

    protected function validateMonthRange(): void
    {
        if ($this->resolvedRange() !== null) {
            return;
        }

        $start = self::monthStart($this->startMonth);
        $end = self::monthStart($this->endMonth);

        if ($start === null || $end === null || $end->lt($start)) {
            Notification::make()
                ->title(__('End month must be on or after start month.'))
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title(__('You can select at most 5 years (60 months).'))
            ->danger()
            ->send();
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    public function resolvedRange(): ?array
    {
        $start = self::monthStart($this->startMonth);
        $end = self::monthStart($this->endMonth);

        if ($start === null || $end === null || $end->lt($start)) {
            return null;
        }

        $monthCount = $start->diffInMonths($end) + 1;

        if ($monthCount > 60) {
            return null;
        }

        return [
            $start->toDateString(),
            $end->copy()->endOfMonth()->toDateString(),
        ];
    }

    /**
     * @return array{
     *     sale_amount: float,
     *     purchase_cost: float,
     *     expense: float,
     *     sell_profit: float,
     * }
     */
    public function summary(): array
    {
        $range = $this->resolvedRange();

        if ($range === null) {
            return [
                'sale_amount' => 0.0,
                'purchase_cost' => 0.0,
                'expense' => 0.0,
                'sell_profit' => 0.0,
            ];
        }

        return self::summaryForRange($range[0], $range[1]);
    }

    /**
     * @return array{
     *     sale_amount: float,
     *     purchase_cost: float,
     *     expense: float,
     *     sell_profit: float,
     * }
     */
    public static function summaryForRange(string $rangeStart, string $rangeEnd): array
    {
        $orders = Order::query();
        self::whereBetweenDates($orders, 'date', $rangeStart, $rangeEnd);

        $totals = $orders->toBase()
            ->selectRaw('SUM(receivable - product_returned) as sale_amount')
            ->selectRaw('SUM(purchase_cost) as purchase_cost')
            ->selectRaw('SUM(profit) as sell_profit')
            ->first();

        $expenses = Expense::query();
        self::whereBetweenDates($expenses, 'expense_date', $rangeStart, $rangeEnd);

        return [
            'sale_amount' => round((float) ($totals->sale_amount ?? 0), 2),
            'purchase_cost' => round((float) ($totals->purchase_cost ?? 0), 2),
            'expense' => round((float) $expenses->sum('expense_amount'), 2),
            'sell_profit' => round((float) ($totals->sell_profit ?? 0), 2),
        ];
    }

    public static function topSaleProductsQuery(string $rangeStart, string $rangeEnd): Builder
    {
        $ordersInRange = function (Builder $orderQuery) use ($rangeStart, $rangeEnd): void {
            self::whereBetweenDates($orderQuery, 'date', $rangeStart, $rangeEnd);
        };

        $query = Product::query()
            ->whereHas('orderDetails', function (Builder $detailQuery) use ($ordersInRange): void {
                $detailQuery->whereHas('order', $ordersInRange);
            });

        Product::withSoldAndReturnSums($query, $ordersInRange);

        return Product::orderByNetSaleAmount($query);
    }

    /**
     * @return Collection<int, array{product_name: string, quantity: float, sale_amount: float}>
     */
    public static function topSaleProducts(string $rangeStart, string $rangeEnd): Collection
    {
        return self::topSaleProductsQuery($rangeStart, $rangeEnd)
            ->get()
            ->map(fn (Product $product): array => [
                'product_name' => $product->product_name,
                'quantity' => $product->netSoldQuantity(),
                'sale_amount' => $product->netSaleAmount(),
            ]);
    }

    public static function whereBetweenDates(Builder $query, string $column, string $rangeStart, string $rangeEnd): Builder
    {
        return $query->whereBetween($column, [$rangeStart, $rangeEnd.' 23:59:59']);
    }

    public static function normalizeMonthInput(?string $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}$/', $value) === 1) {
            return $value;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            return Carbon::parse($value)->format('Y-m');
        }

        return null;
    }

    public static function monthStart(string $month): ?CarbonInterface
    {
        $normalized = self::normalizeMonthInput($month);

        if ($normalized === null) {
            return null;
        }

        return Carbon::createFromFormat('Y-m', $normalized)->startOfMonth();
    }
}
