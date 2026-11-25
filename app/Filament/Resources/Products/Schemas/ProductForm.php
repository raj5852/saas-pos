<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use App\Models\Unit;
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
                Section::make('Product')
                    ->icon(Heroicon::OutlinedCube)
                    ->columns(2)
                    ->schema([
                        TextInput::make('product_name')
                            ->required()
                            ->maxLength(255)
                            ->autofocus()
                            ->scopedUnique(Product::class, ignoreRecord: true),
                        TextInput::make('product_code')
                            ->maxLength(255)
                            ->scopedUnique(Product::class, ignoreRecord: true),
                        Select::make('category_id')
                            ->label('Category')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('brand_id')
                            ->label('Brand')
                            ->relationship('brand', 'name')
                            ->searchable()
                            ->preload(),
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
                Section::make('Units and stock')
                    ->icon(Heroicon::OutlinedScale)
                    ->columns(2)
                    ->hiddenOn('edit')
                    ->schema([
                        Hidden::make('_main_unit_name')
                            ->dehydrated(false),
                        Hidden::make('_sub_unit_name')
                            ->dehydrated(false),
                        Select::make('unit_id')
                            ->label('Main unit')
                            ->relationship('unit', 'unit_name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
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
                            ->label('Sub unit')
                            ->options(fn (Get $get): array => Unit::subunitOptions($get('unit_id')))
                            ->searchable()
                            ->preload()
                            ->live()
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
                                $label = 'opening stock';
                                $unitName = $get('_main_unit_name');

                                return filled($unitName) ? "{$label} ({$unitName})" : $label;
                            })
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0),
                        TextInput::make('second_opening_stock')
                            ->label(function (Get $get): string {
                                $label = 'Sub opening stock';
                                $unitName = $get('_sub_unit_name');

                                return filled($unitName) ? "{$label} ({$unitName})" : $label;
                            })
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->visible(fn (Get $get): bool => filled($get('sub_unit')))
                            ->required(fn (Get $get): bool => filled($get('sub_unit'))),
                    ]),
                Section::make('Pricing')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->columns(2)
                    ->schema([
                        TextInput::make('sale_price')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->prefix('৳'),
                        TextInput::make('purchase_cost')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->prefix('৳'),
                    ]),
            ]);
    }
}
