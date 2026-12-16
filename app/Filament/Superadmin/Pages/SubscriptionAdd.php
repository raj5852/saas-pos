<?php

namespace App\Filament\Superadmin\Pages;

use App\Models\SubscriptionHistory;
use App\Models\Tenant;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * @property-read Schema $form
 */
class SubscriptionAdd extends Page implements HasTable
{
    use InteractsWithTable;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static ?string $slug = 'subscription-add';

    protected static ?string $navigationLabel = 'Subscription add';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 2;

    public function mount(): void
    {
        $this->form->fill();
    }

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tenant_id')
                    ->label('Shop')
                    ->options(fn (): array => Tenant::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->required()
                    ->native(false),
                TextInput::make('months')
                    ->label('Months')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(120)
                    ->required(),
                TextInput::make('monthly_cost')
                    ->label('Monthly cost')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(9999999999.99)
                    ->step(0.01)
                    ->required(),
            ])
            ->columns(3)
            ->statePath('data');
    }

    public function add(): void
    {
        $data = $this->form->getState();
        $tenant = Tenant::query()->find($data['tenant_id'] ?? null);

        if ($tenant === null) {
            Notification::make()
                ->title('Select a shop')
                ->danger()
                ->send();

            return;
        }

        try {
            $history = $tenant->addSubscription((int) $data['months'], (float) $data['monthly_cost']);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title('Subscription added')
            ->body('Ends '.$history->end_date->toFormattedDateString())
            ->success()
            ->send();

        $this->form->fill();
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->heading('Subscription history')
            ->columns([
                TextColumn::make('tenant.name')
                    ->label('Shop')
                    ->searchable(),
                TextColumn::make('months')
                    ->label('Months'),
                TextColumn::make('monthly_cost')
                    ->label('Monthly cost')
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state)),
                TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state))
                    ->summarize(Sum::make()->formatStateUsing(
                        fn ($state): ?string => ($state === null || $state === '') ? null : money((float) $state),
                    )),
                TextColumn::make('previous_end_date')
                    ->label('Previous end date')
                    ->date()
                    ->placeholder('—'),
                TextColumn::make('end_date')
                    ->label('New end date')
                    ->date(),
                TextColumn::make('created_at')
                    ->label('Added')
                    ->dateTime(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('tenant')
                    ->label('Shop')
                    ->placeholder('Select a shop')
                    ->relationship('tenant', 'name')
                    ->searchable()
                    ->preload()
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->toolbarActions([]);
    }

    /**
     * @return Builder<SubscriptionHistory>
     */
    #[Unexposed]
    protected function getTableQuery(): Builder
    {
        return SubscriptionHistory::query()->with('tenant');
    }

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('add')
                    ->footer([
                        Actions::make([
                            Action::make('add')
                                ->label('Add subscription')
                                ->submit('add'),
                        ]),
                    ]),
                EmbeddedTable::make(),
            ]);
    }
}
