<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Product;
use App\Models\Setting;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

class PrintBarcode extends Page
{
    use HasPageShield;
    use TranslatesNavigation;

    protected static ?string $slug = 'print-barcode';

    protected static ?string $navigationLabel = 'Print Barcode';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = 'Product Information';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.print-barcode';

    public string $paper = 'sheet-40';

    public bool $showName = true;

    public bool $showBarcode = true;

    public bool $showCode = true;

    public bool $showPrice = true;

    public int $zoom = 100;

    public string $productSearch = '';

    /**
     * @var list<array{id: int, name: string, code: string, price: float, quantity: int}>
     */
    public array $lines = [];

    public function setZoom(int $zoom): void
    {
        if (! in_array($zoom, [100, 150, 200], true)) {
            return;
        }

        $this->zoom = $zoom;
    }

    public function addFirstResult(): void
    {
        $search = trim($this->productSearch);

        if ($search === '') {
            return;
        }

        $product = Product::query()->where('product_code', $search)->first()
            ?? $this->productResults()->first();

        if ($product === null) {
            return;
        }

        $this->addProduct($product->id);
    }

    public function addProduct(int $productId): void
    {
        $product = Product::query()->find($productId);

        if ($product === null) {
            return;
        }

        foreach ($this->lines as $index => $line) {
            if ($line['id'] === $product->id) {
                $this->lines[$index]['quantity'] = min(100, $line['quantity'] + 1);
                $this->productSearch = '';

                return;
            }
        }

        $this->lines[] = [
            'id' => $product->id,
            'name' => (string) $product->product_name,
            'code' => (string) ($product->product_code ?? ''),
            'price' => round((float) $product->sale_price, 2),
            'quantity' => 1,
        ];
        $this->productSearch = '';
    }

    public function removeLine(int $index): void
    {
        if (! isset($this->lines[$index])) {
            return;
        }

        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    public function resetLines(): void
    {
        $this->lines = [];
        $this->productSearch = '';
    }

    public function updatedLines(): void
    {
        foreach ($this->lines as $index => $line) {
            $this->lines[$index]['quantity'] = min(100, max(1, (int) ($line['quantity'] ?? 1)));
        }
    }

    public function updatedPaper(): void
    {
        foreach ($this->paperChoices() as $options) {
            if (array_key_exists($this->paper, $options)) {
                return;
            }
        }

        $this->paper = 'sheet-40';
    }

    /**
     * @return array<string, array<string, array{label: string, per_sheet: int, columns: int, size: string}>>
     */
    public function paperChoices(): array
    {
        return [
            'Sheets' => [
                'sheet-40' => ['label' => '40 per sheet (a4) (1.799 * 1.003)', 'per_sheet' => 40, 'columns' => 4, 'size' => '1.799 * 1.003'],
                'sheet-30' => ['label' => '30 per sheet (2.625 * 1)', 'per_sheet' => 30, 'columns' => 3, 'size' => '2.625 * 1'],
                'sheet-24' => ['label' => '24 per sheet (a4) (2.48 * 1.334)', 'per_sheet' => 24, 'columns' => 3, 'size' => '2.48 * 1.334'],
                'sheet-20' => ['label' => '20 per sheet (4 * 1)', 'per_sheet' => 20, 'columns' => 2, 'size' => '4 * 1'],
                'sheet-18' => ['label' => '18 per sheet (a4) (2.5 * 1.835)', 'per_sheet' => 18, 'columns' => 3, 'size' => '2.5 * 1.835'],
                'sheet-14' => ['label' => '14 per sheet (4 * 1.33)', 'per_sheet' => 14, 'columns' => 2, 'size' => '4 * 1.33'],
                'sheet-12' => ['label' => '12 per sheet (a4) (2.5 * 2.834)', 'per_sheet' => 12, 'columns' => 3, 'size' => '2.5 * 2.834'],
                'sheet-10' => ['label' => '10 per sheet (4 * 2)', 'per_sheet' => 10, 'columns' => 2, 'size' => '4 * 2'],
            ],
            'Stickers' => [
                'sticker-50x25' => ['label' => 'Stickers - 50mm x 25mm', 'per_sheet' => 1, 'columns' => 1, 'size' => '50mm x 25mm'],
                'sticker-50x30' => ['label' => 'Stickers - 50mm x 30mm', 'per_sheet' => 1, 'columns' => 1, 'size' => '50mm x 30mm'],
                'sticker-53x32' => ['label' => 'Stickers - 53mm x 32mm (Avery 22806)', 'per_sheet' => 1, 'columns' => 1, 'size' => '53mm x 32mm'],
                'sticker-57x32' => ['label' => 'Stickers - 57mm x 32mm', 'per_sheet' => 1, 'columns' => 1, 'size' => '57mm x 32mm'],
                'sticker-63x29' => ['label' => 'Stickers - 63mm x 29mm', 'per_sheet' => 1, 'columns' => 1, 'size' => '63mm x 29mm'],
                'sticker-63x38' => ['label' => 'Stickers - 63mm x 38mm', 'per_sheet' => 1, 'columns' => 1, 'size' => '63mm x 38mm'],
                'sticker-70x36' => ['label' => 'Stickers - 70mm x 36mm', 'per_sheet' => 1, 'columns' => 1, 'size' => '70mm x 36mm'],
                'sticker-70x37' => ['label' => 'Stickers - 70mm x 37mm', 'per_sheet' => 1, 'columns' => 1, 'size' => '70mm x 37mm'],
                'sticker-74x52' => ['label' => 'Stickers - 74mm x 52mm', 'per_sheet' => 1, 'columns' => 1, 'size' => '74mm x 52mm'],
                'sticker-80x50' => ['label' => 'Stickers - 80mm x 50mm', 'per_sheet' => 1, 'columns' => 1, 'size' => '80mm x 50mm'],
                'sticker-100x50' => ['label' => 'Stickers - 100mm x 50mm', 'per_sheet' => 1, 'columns' => 1, 'size' => '100mm x 50mm'],
                'sticker-100x70' => ['label' => 'Stickers - 100mm x 70mm', 'per_sheet' => 1, 'columns' => 1, 'size' => '100mm x 70mm'],
                'sticker-105x37' => ['label' => 'Stickers - 105mm x 37mm', 'per_sheet' => 1, 'columns' => 1, 'size' => '105mm x 37mm'],
                'sticker-105x48' => ['label' => 'Stickers - 105mm x 48mm', 'per_sheet' => 1, 'columns' => 1, 'size' => '105mm x 48mm'],
                'sticker-105x74' => ['label' => 'Stickers - 105mm x 74mm', 'per_sheet' => 1, 'columns' => 1, 'size' => '105mm x 74mm'],
                'sticker-148x105' => ['label' => 'Stickers - 148mm x 105mm (A5)', 'per_sheet' => 1, 'columns' => 1, 'size' => '148mm x 105mm'],
            ],
        ];
    }

    /**
     * @return array{label: string, per_sheet: int, columns: int, size: string}
     */
    public function paperChoice(): array
    {
        foreach ($this->paperChoices() as $options) {
            if (isset($options[$this->paper])) {
                return $options[$this->paper];
            }
        }

        return $this->paperChoices()['Sheets']['sheet-40'];
    }

    public function isSticker(): bool
    {
        return str_starts_with($this->paper, 'sticker-');
    }

    public function labelWidth(): string
    {
        return $this->labelMeasurement()['width'];
    }

    public function labelHeight(): string
    {
        return $this->labelMeasurement()['height'];
    }

    /**
     * @return array{
     *     sticker: bool,
     *     columns: int,
     *     per_sheet: int,
     *     label_width: string,
     *     label_height: string,
     *     page_size: string,
     *     page_width: string,
     *     page_height: string,
     *     show_name: bool,
     *     show_barcode: bool,
     *     show_code: bool,
     *     show_price: bool,
     *     labels: list<array{name: string, code: string, price: string}>
     * }
     */
    public function printPayload(): array
    {
        $choice = $this->paperChoice();
        $measurement = $this->labelMeasurement();
        $columns = $this->isSticker() ? 1 : $choice['columns'];
        $perSheet = $this->isSticker() ? 1 : $choice['per_sheet'];
        $rows = intdiv($perSheet, $columns);
        $a4 = ! $this->isSticker() && str_contains($choice['label'], '(a4)');
        $labels = [];

        foreach ($this->lines as $line) {
            $copies = min(100, max(1, (int) $line['quantity']));
            $price = $this->priceText((float) $line['price']);

            for ($copy = 0; $copy < $copies; $copy++) {
                $labels[] = [
                    'name' => (string) $line['name'],
                    'code' => (string) $line['code'],
                    'price' => $price,
                ];
            }
        }

        return [
            'sticker' => $this->isSticker(),
            'columns' => $columns,
            'per_sheet' => $perSheet,
            'label_width' => $measurement['width'],
            'label_height' => $measurement['height'],
            'page_size' => $this->isSticker()
                ? $measurement['width'].' '.$measurement['height']
                : ($a4 ? 'A4' : $this->scaledLength($measurement['width'], $columns).' '.$this->scaledLength($measurement['height'], $rows)),
            'page_width' => $this->isSticker()
                ? $measurement['width']
                : ($a4 ? '210mm' : $this->scaledLength($measurement['width'], $columns)),
            'page_height' => $this->isSticker()
                ? $measurement['height']
                : ($a4 ? '297mm' : $this->scaledLength($measurement['height'], $rows)),
            'show_name' => $this->showName,
            'show_barcode' => $this->showBarcode,
            'show_code' => $this->showCode,
            'show_price' => $this->showPrice,
            'labels' => $labels,
        ];
    }

    /**
     * @return array{scale: float, width: float, height: float}
     */
    public function previewMetrics(): array
    {
        $measurement = $this->labelMeasurement();
        $widthPx = $this->cssLengthToPx($measurement['width']);
        $heightPx = $this->cssLengthToPx($measurement['height']);
        $scale = min(1, 240 / $widthPx) * ($this->zoom / 100);

        return [
            'scale' => round($scale, 4),
            'width' => round($widthPx * $scale, 2),
            'height' => round($heightPx * $scale, 2),
        ];
    }

    /**
     * @return array{width: string, height: string}
     */
    private function labelMeasurement(): array
    {
        $size = $this->paperChoice()['size'];

        if (preg_match('/^([\d.]+)mm x ([\d.]+)mm$/', $size, $matches) === 1) {
            return [
                'width' => $matches[1].'mm',
                'height' => $matches[2].'mm',
            ];
        }

        if (preg_match('/^([\d.]+) \* ([\d.]+)$/', $size, $matches) === 1) {
            return [
                'width' => $matches[1].'in',
                'height' => $matches[2].'in',
            ];
        }

        return [
            'width' => '1.799in',
            'height' => '1.003in',
        ];
    }

    private function cssLengthToPx(string $length): float
    {
        if (str_ends_with($length, 'mm')) {
            return (float) $length / 25.4 * 96;
        }

        return (float) $length * 96;
    }

    private function scaledLength(string $length, int $factor): string
    {
        $unit = str_ends_with($length, 'mm') ? 'mm' : 'in';
        $value = (float) $length * $factor;
        $formatted = rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');

        return $formatted.$unit;
    }

    /**
     * @return Collection<int, Product>
     */
    public function productResults(): Collection
    {
        $search = trim($this->productSearch);

        if ($search === '') {
            return collect();
        }

        return Product::query()
            ->where(function (Builder $query) use ($search): void {
                $query->containing('product_name', $search)
                    ->orWhere(fn (Builder $nested): Builder => $nested->containing('product_code', $search));
            })
            ->orderBy('product_name')
            ->limit(8)
            ->get();
    }

    public function priceText(float $price): string
    {
        return number_format($price, 2).' '.Setting::currencyName();
    }

    public function labelSize(): string
    {
        return $this->paperChoice()['size'];
    }

    public function labelsPerSheet(): int
    {
        return $this->paperChoice()['per_sheet'];
    }

    public function labelCount(): int
    {
        return array_sum(array_map(
            fn (array $line): int => min(100, max(1, (int) $line['quantity'])),
            $this->lines,
        ));
    }

    public function pageCount(): int
    {
        $count = $this->labelCount();

        if ($count === 0) {
            return 0;
        }

        return (int) ceil($count / $this->labelsPerSheet());
    }

    /**
     * @return list<array{id: int, name: string, code: string, price: float, quantity: int}>
     */
    public function sheetLabels(): array
    {
        $labels = [];

        foreach ($this->lines as $line) {
            $copies = min(100, max(1, (int) $line['quantity']));

            for ($copy = 0; $copy < $copies; $copy++) {
                $labels[] = $line;

                if (count($labels) >= 40) {
                    return $labels;
                }
            }
        }

        return $labels;
    }
}
