<?php

namespace App\Filament\Resources\Damages\Schemas;

use App\Models\Product;
use App\Models\ProductImei;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class DamageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Damage details'))
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->columns(1)
                    ->schema([
                        Select::make('product_id')
                            ->label(__('Product'))
                            ->relationship(
                                name: 'product',
                                titleAttribute: 'product_name',
                                modifyQueryUsing: fn ($query) => $query->with('inventory')->orderBy('product_name'),
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->columnSpanFull()
                            ->helperText(
                                fn (Get $get): ?string => filled($get('_available_stock_in_text'))
                                    ? __('Available stock: :stock', ['stock' => $get('_available_stock_in_text')])
                                    : null,
                            )
                            ->afterStateUpdated(fn (Set $set, mixed $state): mixed => self::syncProductContext($set, $state))
                            ->afterStateHydrated(fn (Set $set, mixed $state): mixed => self::syncProductContext($set, $state)),
                        Hidden::make('_main_unit_name')
                            ->dehydrated(false),
                        Hidden::make('_sub_unit_name')
                            ->dehydrated(false),
                        Hidden::make('_available_stock_in_text')
                            ->dehydrated(false),
                        Hidden::make('_has_imei')
                            ->dehydrated(false),
                        Select::make('imeis')
                            ->label(__('IMEI'))
                            ->multiple()
                            ->searchable()
                            ->options(fn (Get $get): array => self::unsoldImeiOptions($get('product_id')))
                            ->required(fn (Get $get): bool => (bool) $get('_has_imei'))
                            ->visible(fn (Get $get): bool => (bool) $get('_has_imei'))
                            ->columnSpanFull(),
                        TextInput::make('main_unit_qty')
                            ->label(fn (Get $get): string => self::mainQuantityLabel($get))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->required(fn (Get $get): bool => filled($get('product_id')) && ! $get('_has_imei'))
                            ->visible(fn (Get $get): bool => filled($get('product_id')) && ! $get('_has_imei')),
                        TextInput::make('sub_unit_qty')
                            ->label(fn (Get $get): string => self::subQuantityLabel($get))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->visible(fn (Get $get): bool => filled($get('product_id'))
                                && ! $get('_has_imei')
                                && filled($get('_sub_unit_name'))),
                        DatePicker::make('date')
                            ->required()
                            ->default(now()),
                        Textarea::make('note')
                            ->rows(3)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function mainQuantityLabel(Get $get): string
    {
        $unitName = $get('_main_unit_name');

        if (filled($unitName)) {
            return __('Quantity')." ({$unitName})";
        }

        return __('Quantity');
    }

    private static function subQuantityLabel(Get $get): string
    {
        $unitName = $get('_sub_unit_name');

        if (filled($unitName)) {
            return __('Quantity')." ({$unitName})";
        }

        return __('Sub quantity');
    }

    private static function syncProductContext(Set $set, mixed $productId): void
    {
        if (blank($productId)) {
            $set('_main_unit_name', null);
            $set('_sub_unit_name', null);
            $set('_available_stock_in_text', null);
            $set('_has_imei', false);
            $set('main_unit_qty', 0);
            $set('sub_unit_qty', 0);
            $set('imeis', []);

            return;
        }

        $product = Product::query()->with('inventory')->find($productId);

        if ($product === null) {
            return;
        }

        $zeroText = '0 '.$product->main_unit_name;

        if ($product->hasSubUnitStock()) {
            $zeroText = $zeroText.' 0 '.$product->sub_unit_name;
        }

        $set('_main_unit_name', $product->main_unit_name);
        $set('_sub_unit_name', $product->hasSubUnitStock() ? $product->sub_unit_name : null);
        $set('_available_stock_in_text', $product->inventory?->available_stock_in_text ?? $zeroText);
        $set('_has_imei', (bool) $product->has_imei);
        $set('main_unit_qty', 0);
        $set('sub_unit_qty', 0);
        $set('imeis', []);
    }

    /**
     * @return array<string, string>
     */
    private static function unsoldImeiOptions(mixed $productId): array
    {
        if (blank($productId)) {
            return [];
        }

        return ProductImei::query()
            ->unsold()
            ->where('product_id', $productId)
            ->orderBy('imei')
            ->pluck('imei', 'imei')
            ->all();
    }
}
