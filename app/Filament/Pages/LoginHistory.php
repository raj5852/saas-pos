<?php

namespace App\Filament\Pages;

use App\Enums\LoginHistoryStatus;
use App\Filament\Concerns\TranslatesNavigation;
use App\Models\LoginHistory as LoginHistoryModel;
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

class LoginHistory extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;
    use TranslatesNavigation;

    protected static ?string $slug = 'login-history';

    protected static ?string $navigationLabel = 'Login history';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static string|UnitEnum|null $navigationGroup = 'Setting & Customize';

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
        return __('Login history');
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('Time'))
                    ->wrapHeader()
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label(__('User'))
                    ->wrapHeader()
                    ->sortable(),
                TextColumn::make('browser')
                    ->wrapHeader()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('device')
                    ->wrapHeader()
                    ->sortable()
                    ->searchable(),
                // TextColumn::make('status')
                //     ->wrapHeader()
                //     ->badge()
                //     ->formatStateUsing(fn (LoginHistoryStatus $state): string => $state->label())
                //     ->color(fn (LoginHistoryStatus $state): string => match ($state) {
                //         LoginHistoryStatus::Login => 'success',
                //         LoginHistoryStatus::Logout => 'gray',
                //     })
                //     ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                $this->occurredDateFilter('start_date', 'Start date', '>='),
                $this->occurredDateFilter('end_date', 'End date', '<='),
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(LoginHistoryStatus::class)
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->deferFilters(false)
            ->recordActions([])
            ->toolbarActions([]);
    }

    private function occurredDateFilter(string $name, string $label, string $operator): Filter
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
     * @return Builder<LoginHistoryModel>
     */
    #[Unexposed]
    protected function getTableQuery(): Builder
    {
        return LoginHistoryModel::query()->with('user');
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
