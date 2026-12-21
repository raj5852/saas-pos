<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\Resources\Brands\Schemas\BrandForm;
use App\Filament\Resources\Categories\Schemas\CategoryForm;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Product'))
                    ->icon(Heroicon::OutlinedCube)
                    ->columns(2)
                    ->schema([
                        TextInput::make('product_name')
                            ->required()
                            ->maxLength(255)
                            ->autofocus(),
                        TextInput::make('product_code')
                            ->label(__('Product code'))
                            ->required()
                            ->length(Product::PRODUCT_CODE_LENGTH)
                            ->regex('/^\d{'.Product::PRODUCT_CODE_LENGTH.'}$/')
                            ->default(fn (): string => Product::generateProductCode())
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set(
                                'product_code',
                                filled($state) ? preg_replace('/\s+/', '', $state) : null,
                            ))
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state)
                                ? preg_replace('/\s+/', '', $state)
                                : null)
                            ->suffixAction(
                                Action::make('generateProductCode')
                                    ->label(__('Generate'))
                                    ->icon(Heroicon::OutlinedArrowPath)
                                    ->tooltip(__('Generate new code'))
                                    ->action(fn (Set $set): mixed => $set(
                                        'product_code',
                                        Product::generateProductCode(),
                                    )),
                            )
                            ->scopedUnique(Product::class, ignoreRecord: true),
                        Select::make('category_id')
                            ->label(__('Category'))
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->columnSpanFull()
                            ->required()
                            ->createOptionForm(fn (Schema $schema): Schema => CategoryForm::configure($schema))
                            ->createOptionAction(
                                fn (Action $action): Action => $action
                                    ->label(__('Add Category'))
                                    ->icon(Heroicon::OutlinedPlus)
                                    ->button()
                                    ->authorize(fn (): bool => (bool) auth()->user()?->can('create', Category::class))
                                    ->modalHeading(__('Add Category')),
                            ),
                        Select::make('brand_id')
                            ->label(__('Brand'))
                            ->relationship('brand', 'name')
                            ->searchable()
                            ->columnSpanFull()
                            ->preload()
                            ->createOptionForm(fn (Schema $schema): Schema => BrandForm::configure($schema))
                            ->createOptionAction(
                                fn (Action $action): Action => $action
                                    ->label(__('Add Brand'))
                                    ->icon(Heroicon::OutlinedPlus)
                                    ->button()
                                    ->authorize(fn (): bool => (bool) auth()->user()?->can('create', Brand::class))
                                    ->modalHeading(__('Add Brand')),
                            ),
                        Textarea::make('product_details')
                            ->rows(3)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                        FileUpload::make('product_image')
                            ->image()
                            ->disk('public')
                            ->directory('products')
                            ->visibility('public')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(2048)
                            ->optimize('webp')
                            ->image()
                            ->resize(50)
                            ->columnSpanFull(),
                    ]),
                Section::make(__('Units and stock'))
                    ->icon(Heroicon::OutlinedScale)
                    ->columns(2)
                    ->hiddenOn('edit')
                    ->schema([
                        Checkbox::make('has_imei')
                            ->label(__('Has IMEI'))
                            ->live()
                            ->columnSpanFull()
                            ->visible(fn (): bool => Setting::current()->has_imei)
                            ->afterStateUpdated(function (Set $set, ?bool $state): void {
                                if (! $state) {
                                    return;
                                }

                                $defaultUnitId = Unit::defaultUnitId();

                                if ($defaultUnitId === null) {
                                    return;
                                }

                                $set('unit_id', $defaultUnitId);
                                $set('_main_unit_name', Unit::unitName($defaultUnitId));
                                $set('sub_unit', null);
                                $set('_sub_unit_name', null);
                                $set('first_opening_stock', 0);
                                $set('second_opening_stock', null);
                            }),
                        Hidden::make('_main_unit_name')
                            ->dehydrated(false),
                        Hidden::make('_sub_unit_name')
                            ->dehydrated(false),
                        Select::make('unit_id')
                            ->label(__('Main unit'))
                            ->relationship('unit', 'unit_name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->disabled(fn (Get $get): bool => (bool) $get('has_imei'))
                            ->dehydrated()
                            ->afterStateHydrated(function (Set $set, mixed $state): void {
                                $set('_main_unit_name', Unit::unitName($state));
                            })
                            ->afterStateUpdated(function (Set $set, mixed $state): void {
                                $set('_main_unit_name', Unit::unitName($state));
                                $set('sub_unit', null);
                                $set('_sub_unit_name', null);
                                $set('second_opening_stock', null);
                            }),
                        Select::make('sub_unit')
                            ->label(__('Sub unit'))
                            ->options(fn (Get $get): array => Unit::subunitOptions($get('unit_id')))
                            ->searchable()
                            ->preload()
                            ->live()
                            ->hidden(fn (Get $get): bool => (bool) $get('has_imei'))
                            ->disabled(fn (Get $get): bool => Unit::subunitOptions($get('unit_id')) === [])
                            ->afterStateHydrated(function (Set $set, mixed $state): void {
                                $set('_sub_unit_name', Unit::unitName($state));
                            })
                            ->afterStateUpdated(function (Get $get, Set $set, mixed $state): void {
                                if (blank($state)) {
                                    $set('_sub_unit_name', null);
                                    $set('second_opening_stock', null);

                                    return;
                                }

                                $options = Unit::subunitOptions($get('unit_id'));
                                $set('_sub_unit_name', $options[$state] ?? Unit::unitName($state));
                                $set('second_opening_stock', 0);
                            }),
                        TextInput::make('first_opening_stock')
                            ->label(function (Get $get): string {
                                $label = __('Opening stock');
                                $unitName = $get('_main_unit_name');

                                return filled($unitName) ? "{$label} ({$unitName})" : $label;
                            })
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(999_999)
                            ->default(0)
                            ->hidden(fn (Get $get): bool => (bool) $get('has_imei')),
                        TextInput::make('second_opening_stock')
                            ->label(function (Get $get): string {
                                $label = __('Sub opening stock');
                                $unitName = $get('_sub_unit_name');

                                return filled($unitName) ? "{$label} ({$unitName})" : $label;
                            })
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(999_999)
                            ->visible(fn (Get $get): bool => ! $get('has_imei') && filled($get('sub_unit')))
                            ->required(fn (Get $get): bool => ! $get('has_imei') && filled($get('sub_unit'))),
                    ]),
                Section::make(__('Pricing'))
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->columns(2)
                    ->schema([
                        TextInput::make('sale_price')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(9999999999.99)
                            ->prefix(fn (): string => Setting::currencyName()),
                        TextInput::make('purchase_cost')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(9999999999.99)
                            ->prefix(fn (): string => Setting::currencyName()),
                    ]),
            ]);
    }
}
