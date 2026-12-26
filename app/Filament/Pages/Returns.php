<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Tables\CustomerLedgerTable;
use App\Models\Customer;
use App\Models\ReturnList;
use App\Models\ReturnListProduct;
use App\Models\Setting;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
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

class Returns extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;
    use TranslatesNavigation;

    protected static ?string $slug = 'returns';

    protected static ?string $navigationLabel = 'Returns';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Sale & Purchase';

    protected static ?int $navigationSort = 3;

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
        return __('Returns');
    }

    /**
     * @return array{returned_today: float, return_count_today: int, total_returned: float, return_count: int}
     */
    public static function summaryFigures(): array
    {
        $today = ReturnList::query()->whereDate('sale_date', now()->toDateString());

        return [
            'returned_today' => round((float) $today->clone()->sum('total'), 2),
            'return_count_today' => $today->clone()->count(),
            'total_returned' => round((float) ReturnList::query()->sum('total'), 2),
            'return_count' => ReturnList::query()->count(),
        ];
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order.invoice_no')
                    ->label(__('Bill No.'))
                    ->wrapHeader()
                    ->sortable(),
                TextColumn::make('customer.name')
                    ->label(__('Customer'))
                    ->wrapHeader()
                    ->sortable()
                    ->color(fn (ReturnList $record): ?string => filled($record->customer?->uuid) ? 'info' : null)
                    ->url(fn (ReturnList $record): ?string => filled($record->customer?->uuid)
                        ? CustomerResource::getUrl('index', [
                            'filters' => [
                                'customer' => ['value' => $record->customer->uuid],
                            ],
                        ])
                        : null),
                TextColumn::make('items')
                    ->label(__('Items'))
                    ->wrapHeader()
                    ->state(function (ReturnList $record): array {
                        return $record->products
                            ->map(fn (ReturnListProduct $line): string => ($line->product?->product_name ?? 'Item').' * '.$line->total_in_text)
                            ->all();
                    })
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->wrap()
                    ->width('18rem')
                    ->placeholder('—'),
                TextColumn::make('imeis')
                    ->label(__('IMEI'))
                    ->wrapHeader()
                    ->state(fn (ReturnList $record): array => $record->returnedImeis())
                    ->listWithLineBreaks()
                    ->placeholder('—')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

                        return $query->whereHas(
                            'products',
                            fn (Builder $productQuery): Builder => $productQuery->where('imeis', 'like', "%{$escaped}%"),
                        );
                    })
                    ->visible(fn (): bool => (bool) Setting::current()->has_imei),
                TextColumn::make('sale_date')
                    ->label(__('Sell Date'))
                    ->wrapHeader()
                    ->date()
                    ->sortable(),
                TextColumn::make('order.discount_amount')
                    ->label(__('Discount'))
                    ->wrapHeader()
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable(),
                TextColumn::make('total')
                    ->label(__('Total'))
                    ->wrapHeader()
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->sortable(),
            ])
            ->filters([
                $this->saleDateFilter('start_date', 'Start date', '>='),
                $this->saleDateFilter('end_date', 'End date', '<='),
                Filter::make('invoice_no')
                    ->schema([
                        TextInput::make('invoice_no')
                            ->label(__('Invoice no'))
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

                        return $query->whereHas(
                            'order',
                            fn (Builder $orderQuery): Builder => $orderQuery->where('invoice_no', (int) $invoice),
                        );
                    }),
                SelectFilter::make('customer')
                    ->label(__('Customer'))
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
                            'products',
                            fn (Builder $productQuery): Builder => $productQuery->where('imeis', 'like', "%{$escaped}%"),
                        );
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(5)
            ->deferFilters(false)
            ->defaultSort('sale_date', 'desc')
            ->recordActions([
                DeleteAction::make()
                    ->successNotification(null)
                    ->using(function (ReturnList $record): bool {
                        $reason = $record->cannotVoidReason();

                        if ($reason !== null) {
                            Notification::make()
                                ->title(__('You cannot delete this return'))
                                ->body(__($reason))
                                ->danger()
                                ->send();

                            return false;
                        }

                        try {
                            $record->void();
                        } catch (InvalidArgumentException $exception) {
                            Notification::make()
                                ->title(__('You cannot delete this return'))
                                ->body(__($exception->getMessage()))
                                ->danger()
                                ->send();

                            return false;
                        }

                        Notification::make()
                            ->title(__('Return deleted'))
                            ->success()
                            ->send();

                        return true;
                    }),
            ])
            ->toolbarActions([]);
    }

    private function saleDateFilter(string $name, string $label, string $operator): Filter
    {
        return Filter::make($name)
            ->schema([
                DatePicker::make('date')
                    ->label(__($label))
                    ->native(false),
            ])
            ->query(function (Builder $query, array $data) use ($operator): Builder {
                $date = $this->filterDate($data['date'] ?? null);

                if ($date === null) {
                    return $query;
                }

                return $query->whereDate('sale_date', $operator, $date);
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
     * @return Builder<ReturnList>
     */
    #[Unexposed]
    protected function getTableQuery(): Builder
    {
        return ReturnList::query()
            ->with(['order', 'customer', 'products.product']);
    }

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                EmbeddedTable::make(),
            ]);
    }
}
