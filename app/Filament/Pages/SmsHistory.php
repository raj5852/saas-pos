<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Tables\CustomerLedgerTable;
use App\Models\Customer;
use App\Models\SmsRecord;
use App\Services\SmsPartCounter;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\DatePicker;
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
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use UnitEnum;

class SmsHistory extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;
    use TranslatesNavigation;

    protected static ?string $slug = 'sms-history';

    protected static ?string $navigationLabel = 'SMS history';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Promotion';

    protected static ?int $navigationSort = 20;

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
        return __('SMS history');
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('Sent at'))
                    ->wrapHeader()
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('customer.name')
                    ->label(__('Customer'))
                    ->wrapHeader()
                    ->sortable()
                    ->color(fn (SmsRecord $record): ?string => filled($record->customer?->uuid) ? 'info' : null)
                    ->url(fn (SmsRecord $record): ?string => filled($record->customer?->uuid)
                        ? CustomerResource::getUrl('index', [
                            'filters' => [
                                'customer' => ['value' => $record->customer->uuid],
                            ],
                        ])
                        : null),
                TextColumn::make('customer.phone')
                    ->label(__('Phone'))
                    ->wrapHeader()
                    ->placeholder('—'),
                TextColumn::make('sms_parts')
                    ->label(__('SMS parts'))
                    ->wrapHeader()
                    ->state(fn (SmsRecord $record): int => SmsPartCounter::partsForMessage((string) $record->body)),
                TextColumn::make('body')
                    ->label(__('Message'))
                    ->wrapHeader()
                    ->wrap()
                    ->width('24rem'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                $this->sentDateFilter('start_date', 'Start date', '>='),
                $this->sentDateFilter('end_date', 'End date', '<='),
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
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->deferFilters(false)
            ->recordActions([])
            ->toolbarActions([]);
    }

    private function sentDateFilter(string $name, string $label, string $operator): Filter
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

                return $query->whereDate('created_at', $operator, $date);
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
     * @return Builder<SmsRecord>
     */
    #[Unexposed]
    protected function getTableQuery(): Builder
    {
        return SmsRecord::query()->with('customer');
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
