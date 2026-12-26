<?php

namespace App\Filament\Pages;

use App\Filament\Actions\CurrentPageFilamentExportHeaderAction;
use App\Filament\Concerns\TranslatesNavigation;
use App\Filament\Pages\Concerns\PaysPurchaseDue;
use App\Filament\Resources\Suppliers\SupplierResource;
use App\Filament\Resources\Suppliers\Tables\SupplierLedgerTable;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Setting;
use App\Models\Supplier;
use BackedEnum;
use Barryvdh\DomPDF\PDF;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use UnitEnum;

class ManagePurchases extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable {
        makeTable as makeBaseTable;
    }
    use PaysPurchaseDue;
    use TranslatesNavigation;

    protected static ?string $slug = 'manage-purchases';

    protected static ?string $navigationLabel = 'Manage Purchases';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Sale & Purchase';

    protected static ?int $navigationSort = 5;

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

    public function getTitle(): string|Htmlable
    {
        return __('Manage Purchases');
    }

    /**
     * @return array{payable_today: float, paid_today: float, due_today: float, purchase_count_today: int, total_payable: float, total_paid: float, total_due: float, purchase_count: int}
     */
    public static function summaryFigures(): array
    {
        $today = Purchase::query()->whereDate('date', now()->toDateString());

        return [
            'payable_today' => round((float) $today->clone()->sum('payable'), 2),
            'paid_today' => round((float) $today->clone()->sum('paid'), 2),
            'due_today' => round((float) $today->clone()->sum('due'), 2),
            'purchase_count_today' => $today->clone()->count(),
            'total_payable' => round((float) Purchase::query()->sum('payable'), 2),
            'total_paid' => round((float) Purchase::query()->sum('paid'), 2),
            'total_due' => round((float) Purchase::query()->sum('due'), 2),
            'purchase_count' => Purchase::query()->count(),
        ];
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('bill_no')
                    ->label(__('Bill No'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('supplier.name')
                    ->label(__('Supplier'))
                    ->sortable()
                    ->searchable()
                    ->color(fn (Purchase $record): ?string => filled($record->supplier?->uuid) && ! $record->supplier?->is_default ? 'info' : null)
                    ->url(fn (Purchase $record): ?string => filled($record->supplier?->uuid) && ! $record->supplier?->is_default
                        ? SupplierResource::getUrl('index', [
                            'filters' => [
                                'supplier' => ['value' => $record->supplier->uuid],
                            ],
                        ])
                        : null),
                TextColumn::make('date')
                    ->label(__('Purchase Date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('details.product.product_name')
                    ->label(__('Items'))
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->placeholder('—'),
                TextColumn::make('imeis.imei')
                    ->label(__('IMEI'))
                    ->listWithLineBreaks()
                    ->placeholder('—')
                    ->searchable()
                    ->visible(fn (): bool => (bool) Setting::current()->has_imei),
                TextColumn::make('payable')
                    ->label(__('Payable'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable()
                    ->summarize($this->moneySum('Total Payable')),
                TextColumn::make('paid')
                    ->label(__('Paid'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable()
                    ->summarize($this->moneySum('Total Paid')),
                TextColumn::make('due')
                    ->label(__('Due'))
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable()
                    ->summarize($this->moneySum('Total Due')),
            ])
            ->filters([
                Filter::make('bill_no')
                    ->schema([
                        TextInput::make('bill_no')
                            ->label(__('Bill No'))
                            ->placeholder(__('Bill no'))
                            ->numeric(),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $billNo = trim((string) ($data['bill_no'] ?? ''));

                        if ($billNo === '') {
                            return $query;
                        }

                        if (! ctype_digit($billNo)) {
                            return $query->whereKey(0);
                        }

                        return $query->where('bill_no', (int) $billNo);
                    }),
                $this->purchaseDateFilter('start_date', 'Start date', '>='),
                $this->purchaseDateFilter('end_date', 'End date', '<='),
                SelectFilter::make('supplier')
                    ->label(__('Supplier'))
                    ->placeholder(__('Select supplier'))
                    ->options(fn (): array => SupplierLedgerTable::supplierOptions())
                    ->optionsLimit(30)
                    ->getSearchResultsUsing(fn (?string $search): array => SupplierLedgerTable::supplierOptions($search))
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

                        return $query->whereHas(
                            'supplier',
                            fn (Builder $supplierQuery): Builder => $supplierQuery->where('uuid', $uuid),
                        );
                    }),
                SelectFilter::make('product')
                    ->label(__('Product'))
                    ->placeholder(__('Select product'))
                    ->options(fn (): array => $this->productOptions())
                    ->optionsLimit(30)
                    ->getSearchResultsUsing(fn (?string $search): array => $this->productOptions($search))
                    ->getOptionLabelUsing(fn (?string $value): ?string => filled($value)
                        ? Product::query()->whereKey($value)->value('product_name')
                        : null)
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->query(function (Builder $query, array $data): Builder {
                        $productId = $data['value'] ?? null;

                        if (blank($productId) || ! ctype_digit((string) $productId)) {
                            return blank($productId) ? $query : $query->whereKey(0);
                        }

                        return $query->whereHas(
                            'details',
                            fn (Builder $detailQuery): Builder => $detailQuery->where('product_id', (int) $productId),
                        );
                    }),
                Filter::make('imei')
                    ->schema([
                        TextInput::make('imei')
                            ->label(__('IMEI')),
                    ])
                    ->visible(fn (): bool => (bool) Setting::current()->has_imei)
                    ->query(function (Builder $query, array $data): Builder {
                        $imei = trim((string) ($data['imei'] ?? ''));

                        if ($imei === '') {
                            return $query;
                        }

                        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $imei);

                        return $query->whereHas(
                            'imeis',
                            fn (Builder $imeiQuery): Builder => $imeiQuery->where('imei', 'like', "%{$escaped}%"),
                        );
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(6)
            ->deferFilters(false)
            ->defaultSort('date', 'desc')
            ->headerActions([
                CurrentPageFilamentExportHeaderAction::make('export')
                    ->label(__('Export PDF'))
                    ->fileName('purchases')
                    ->disableAdditionalColumns()
                    ->defaultFormat('pdf')
                    ->defaultPageOrientation('landscape')
                    ->modifyPdfWriter(fn (PDF $writer): PDF => $writer->setPaper('a4', 'landscape'))
                    ->formatStates($this->purchasesExportFormatStates()),
            ])
            ->toolbarActions([])
            ->recordActions([
                ActionGroup::make([
                    Action::make('invoice')
                        ->label(__('Invoice'))
                        ->icon(Heroicon::Printer)
                        ->url(fn (Purchase $record): string => route('a4-invoice.show', $record))
                        ->openUrlInNewTab(),
                    Action::make('addPayment')
                        ->label(__('Add payment'))
                        ->icon(Heroicon::OutlinedBanknotes)
                        ->visible(fn (Purchase $record): bool => round((float) $record->due, 2) > 0)
                        ->modalHidden()
                        ->action(function (Purchase $record): void {
                            $this->openDuePayment($record);
                        }),
                    Action::make('report')
                        ->label(__('Show report'))
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->url(fn (Purchase $record): string => PurchaseReport::getUrl(['purchase' => $record])),
                    Action::make('edit')
                        ->label(__('Edit'))
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->visible(fn (Purchase $record): bool => ! $record->supplier?->is_default)
                        ->url(fn (Purchase $record): string => PurchaseEdit::getUrl(['purchase' => $record])),
                    DeleteAction::make()
                        ->successNotification(null)
                        ->using(function (Purchase $record): bool {
                            if (! $record->canVoid()) {
                                Notification::make()
                                    ->title(__('You cannot delete this purchase'))
                                    ->body(__('Every line must still have full batch stock (available quantity equals purchased quantity).'))
                                    ->danger()
                                    ->send();

                                return false;
                            }

                            try {
                                $record->void();
                            } catch (InvalidArgumentException $exception) {
                                Notification::make()
                                    ->title(__('You cannot delete this purchase'))
                                    ->body(__($exception->getMessage()))
                                    ->danger()
                                    ->send();

                                return false;
                            }

                            Notification::make()
                                ->title(__('Purchase deleted'))
                                ->success()
                                ->send();

                            return true;
                        }),
                ])
                    ->label(__('Actions'))
                    ->button()
                    ->size('sm')
                    ->icon(Heroicon::OutlinedCog6Tooth),
            ]);
    }

    private function moneySum(string $label): Sum
    {
        return Sum::make()
            ->label(__($label))
            ->formatStateUsing(
                fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state),
            );
    }

    private function purchaseDateFilter(string $name, string $label, string $operator): Filter
    {
        return Filter::make($name)
            ->schema([
                DatePicker::make('date')
                    ->label(__($label))
                    ->placeholder(__($label))
                    ->native(false),
            ])
            ->query(function (Builder $query, array $data) use ($operator): Builder {
                $date = $this->filterDate($data['date'] ?? null);

                if ($date === null) {
                    return $query;
                }

                return $query->whereDate('date', $operator, $date);
            });
    }

    private function filterDate(mixed $value): ?string
    {
        if (! is_string($value) || blank($value)) {
            return null;
        }

        foreach (['Y-m-d', 'Y-m-d H:i:s'] as $format) {
            $parsed = date_create_from_format('!'.$format, $value);

            if ($parsed !== false && $parsed->format($format) === $value) {
                return $parsed->format('Y-m-d');
            }
        }

        return null;
    }

    /**
     * @return array<string, \Closure>
     */
    private function purchasesExportFormatStates(): array
    {
        return [
            'details.product.product_name' => function (?Purchase $record): string {
                if ($record === null) {
                    return '';
                }

                return $record->details
                    ->map(fn (PurchaseDetail $line): string => ($line->product?->product_name ?? __('Item')).' * '.$line->qty_in_text)
                    ->implode('; ');
            },
        ];
    }

    /**
     * @return array<int|string, string>
     */
    private function productOptions(?string $search = null): array
    {
        return Product::query()
            ->when(
                filled($search),
                fn (Builder $query): Builder => $query->where('product_name', 'like', '%'.$search.'%'),
            )
            ->orderBy('product_name')
            ->limit(30)
            ->pluck('product_name', 'id')
            ->all();
    }

    /**
     * @return Builder<Purchase>
     */
    #[Unexposed]
    public function getTableQuery(): Builder
    {
        return Purchase::query()
            ->with(['supplier', 'details.product', 'imeis']);
    }

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                EmbeddedTable::make(),
                View::make('filament.pages.manage-purchase-payment-modal'),
            ]);
    }
}
