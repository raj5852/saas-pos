<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\ReturnList;
use App\Models\ReturnListProduct;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use UnitEnum;

class Returns extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'returns';

    protected static ?string $navigationLabel = 'Returns';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnLeft;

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
        return 'Returns';
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order.invoice_no')
                    ->label('Bill No.')
                    ->wrapHeader()
                    ->sortable(),
                TextColumn::make('customer.name')
                    ->label('Customer')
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
                    ->label('Items')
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
                TextColumn::make('sale_date')
                    ->label('Sell Date')
                    ->wrapHeader()
                    ->date()
                    ->sortable(),
                TextColumn::make('order.discount_amount')
                    ->label('Discount')
                    ->wrapHeader()
                    ->money()
                    ->sortable(),
                TextColumn::make('total')
                    ->label('Total')
                    ->wrapHeader()
                    ->money()
                    ->sortable(),
            ])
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
                                ->body($exception->getMessage())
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
