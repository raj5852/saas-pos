<?php

namespace App\Filament\Pages;

use App\Filament\Actions\CurrentPageFilamentExportHeaderAction;
use App\Filament\Concerns\TranslatesNavigation;
use App\Filament\Pages\Concerns\PaysSaleDue;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Tables\CustomerLedgerTable;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Setting;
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

class Sales extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;
    use PaysSaleDue;
    use TranslatesNavigation;

    protected static ?string $slug = 'sales';

    protected static ?string $navigationLabel = 'Sales';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Sale & Purchase';

    protected static ?int $navigationSort = 2;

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
        return __('Sales');
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_no')
                    ->label(__('Invoice No.'))
                    ->wrapHeader()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('customer.name')
                    ->label(__('Customer'))
                    ->wrapHeader()
                    ->sortable()
                    ->searchable()
                    ->color(fn (Order $record): ?string => filled($record->customer?->uuid) && ! $record->customer?->is_default ? 'info' : null)
                    ->url(fn (Order $record): ?string => filled($record->customer?->uuid) && ! $record->customer?->is_default
                        ? CustomerResource::getUrl('index', [
                            'filters' => [
                                'customer' => ['value' => $record->customer->uuid],
                            ],
                        ])
                        : null),
                TextColumn::make('items')
                    ->label(__('Items'))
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
                TextColumn::make('imeis.imei')
                    ->label(__('IMEI'))
                    ->wrapHeader()
                    ->listWithLineBreaks()
                    ->placeholder('—')
                    ->searchable()
                    ->visible(fn (): bool => (bool) Setting::current()->has_imei),
                TextColumn::make('date')
                    ->label(__('Date'))
                    ->wrapHeader()
                    ->date()
                    ->sortable(),
                TextColumn::make('discount_amount')
                    ->label(__('Discount'))
                    ->wrapHeader()
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable(),
                TextColumn::make('receivable')
                    ->label(__('Receivable'))
                    ->wrapHeader()
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable(),
                TextColumn::make('paid')
                    ->label(__('Paid'))
                    ->wrapHeader()
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable(),
                TextColumn::make('product_returned')
                    ->label(__('Product Returned'))
                    ->wrapHeader()
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable(),
                TextColumn::make('due')
                    ->label(__('Due'))
                    ->wrapHeader()
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable(),
                TextColumn::make('purchase_cost')
                    ->label(__('Purchase Cost'))
                    ->wrapHeader()
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable(),
                TextColumn::make('profit')
                    ->label(__('Profit'))
                    ->wrapHeader()
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable(),
                TextColumn::make('is_paid')
                    ->label(__('Status'))
                    ->wrapHeader()
                    ->badge()
                    ->state(fn (Order $record): string => $record->is_paid ? 'Paid' : 'Due')
                    ->color(fn (string $state): string => $state === 'Paid' ? 'success' : 'danger'),
            ])
            ->filters([
                Filter::make('invoice_no')
                    ->schema([
                        TextInput::make('invoice_no')
                            ->label(__('Bill No'))
                            ->placeholder(__('Bill no'))
                            ->numeric(),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $invoice = trim((string) ($data['invoice_no'] ?? ''));

                        if ($invoice === '') {
                            return $query;
                        }

                        if (! ctype_digit($invoice)) {
                            return $query->whereKey(0);
                        }

                        return $query->where('invoice_no', (int) $invoice);
                    }),
                $this->saleDateFilter('start_date', 'Start date', '>='),
                $this->saleDateFilter('end_date', 'End date', '<='),
                SelectFilter::make('customer')
                    ->label(__('Customer'))
                    ->placeholder(__('Select customer'))
                    ->options(fn (): array => CustomerLedgerTable::customerOptions())
                    ->optionsLimit(30)
                    ->getSearchResultsUsing(fn (?string $search): array => CustomerLedgerTable::customerOptions($search))
                    ->getOptionLabelUsing(fn (?string $value): ?string => filled($value)
                        ? Customer::query()->where('uuid', $value)->value('name')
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
                            'customer',
                            fn (Builder $customerQuery): Builder => $customerQuery->where('uuid', $uuid),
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
                    ->fileName('sales')
                    ->disableAdditionalColumns()
                    ->defaultFormat('pdf')
                    ->defaultPageOrientation('landscape')
                    ->modifyPdfWriter(fn (PDF $writer): PDF => $writer->setPaper('a4', 'landscape'))
                    ->formatStates($this->salesExportFormatStates()),
            ])
            ->toolbarActions([])
            ->recordActions([
                ActionGroup::make([
                    Action::make('invoice')
                        ->label(__('Print'))
                        ->icon(Heroicon::Printer)
                        ->url(fn (Order $record): string => route('sale-invoice.show', $record))
                        ->openUrlInNewTab(),

                    Action::make('chalan')
                        ->label(__('Chalan Print'))
                        ->icon(Heroicon::OutlinedClipboardDocumentList)
                        ->url(fn (Order $record): string => route('sale-chalan.show', $record))
                        ->openUrlInNewTab(),

                    Action::make('edit')
                        ->label(__('Edit'))
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->url(fn (Order $record): string => SaleEdit::getUrl(['order' => $record])),

                    Action::make('report')
                        ->label(__('Show report'))
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->url(fn (Order $record): string => SaleReport::getUrl(['order' => $record])),

                    Action::make('return')
                        ->label(__('Return'))
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->url(fn (Order $record): string => SaleReturn::getUrl(['order' => $record])),
                    Action::make('returnList')
                        ->label(__('Return list'))
                        ->icon(Heroicon::OutlinedListBullet)
                        ->url(fn (Order $record): string => Returns::getUrl([
                            'filters' => [
                                'invoice_no' => ['invoice_no' => (string) $record->invoice_no],
                            ],
                        ])),

                    Action::make('addPayment')
                        ->label(__('Add payment'))
                        ->icon(Heroicon::OutlinedBanknotes)
                        ->visible(fn (Order $record): bool => round((float) $record->due, 2) > 0)
                        ->modalHidden()
                        ->action(function (Order $record): void {
                            $this->openDuePayment($record);
                        }),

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
                                    ->body(__($exception->getMessage()))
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
                    ->label(__('Actions'))
                    ->button()
                    ->size('sm')
                    ->icon(Heroicon::OutlinedCog6Tooth),

            ]);
    }

    private function saleDateFilter(string $name, string $label, string $operator): Filter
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
    private function salesExportFormatStates(): array
    {
        return [
            'items' => function (?Order $record): string {
                if ($record === null) {
                    return '';
                }

                return $record->details
                    ->map(fn (OrderDetail $line): string => ($line->product?->product_name ?? __('Item')).' * '.$line->qty_in_text)
                    ->implode('; ');
            },
            'is_paid' => fn (?Order $record): string => match (true) {
                $record === null => '',
                $record->is_paid => __('Paid'),
                default => __('Due'),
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
     * @return array{sold_today: float, received_today: float, profit_today: float, total_sold: float}
     */
    public function salesSummary(): array
    {
        return self::summaryFigures();
    }

    /**
     * @return array{sold_today: float, received_today: float, profit_today: float, total_sold: float}
     */
    public static function summaryFigures(): array
    {
        $today = Order::query()->whereDate('date', now()->toDateString());

        return [
            'sold_today' => round((float) $today->clone()->toBase()->selectRaw('SUM(receivable - product_returned) as sold_today')->value('sold_today'), 2),
            'received_today' => round((float) $today->clone()->sum('paid'), 2),
            'profit_today' => round((float) $today->clone()->sum('profit'), 2),
            'total_sold' => round((float) Order::query()->toBase()->selectRaw('SUM(receivable - product_returned) as total_sold')->value('total_sold'), 2),
        ];
    }

    /**
     * @return Builder<Order>
     */
    #[Unexposed]
    public function getTableQuery(): Builder
    {
        return Order::query()
            ->with(['customer', 'details.product', 'imeis']);
    }

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.pages.sales-summary'),
                EmbeddedTable::make(),
                View::make('filament.pages.sale-due-payment-modal'),
            ]);
    }
}
