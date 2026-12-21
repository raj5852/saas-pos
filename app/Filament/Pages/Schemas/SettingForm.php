<?php

namespace App\Filament\Pages\Schemas;

use App\Enums\InvoiceDesign;
use App\Enums\InvoiceLogoType;
use App\Enums\PanelColor;
use App\Enums\ShopLocale;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class SettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Settings')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(__('General'))
                            ->icon(Heroicon::OutlinedBuildingStorefront)
                            ->schema(self::generalSchema()),
                        Tab::make(__('Order SMS'))
                            ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                            ->schema(OrderSmsSettingSchema::sections()),
                    ]),
            ]);
    }

    /**
     * @return list<Section>
     */
    private static function generalSchema(): array
    {
        return [
            Section::make(__('Company Details'))
                ->columns(2)
                ->schema([
                    FileUpload::make('logo')
                        ->label(__('Logo'))
                        ->image()
                        ->disk('public')
                        ->directory('settings')
                        ->visibility('public')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(7048)
                        ->optimize('webp')
                        ->resize(50)
                        ->columnSpanFull(),
                    TextInput::make('company_name')
                        ->label(__('Company name'))
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->label(__('Email address'))
                        ->email()
                        ->maxLength(255),
                    TextInput::make('phone')
                        ->label(__('Phone'))
                        ->tel()
                        ->maxLength(30),
                    Textarea::make('address')
                        ->label(__('Address'))
                        ->rows(3)
                        ->maxLength(1000)
                        ->columnSpanFull(),
                ]),
            Section::make(__('Invoice Settings'))
                ->columns(2)
                ->schema([
                    Select::make('invoice_logo_type')
                        ->label(__('Invoice logo type'))
                        ->options(InvoiceLogoType::class)
                        ->required()
                        ->native(false),
                    Select::make('invoice_design')
                        ->label(__('Invoice design'))
                        ->options(InvoiceDesign::class)
                        ->required()
                        ->native(false),
                ]),
            Section::make(__('Other Settings'))
                ->columns(2)
                ->schema([
                    TextInput::make('low_stock_quantity')
                        ->label(__('Low stock quantity'))
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->required(),
                    TextInput::make('currency')
                        ->label(__('Currency'))
                        ->required()
                        ->maxLength(10),
                    Checkbox::make('has_variant')
                        ->label(__('Has variant')),
                    Checkbox::make('has_imei')
                        ->label(__('Has IMEI')),
                ]),
            Section::make(__('Appearance'))
                ->columns(2)
                ->schema([
                    Select::make('locale')
                        ->label(__('Language'))
                        ->options(ShopLocale::class)
                        ->required()
                        ->native(false),
                    Select::make('primary_color')
                        ->label(__('Panel color'))
                        ->options(PanelColor::options())
                        ->allowHtml()
                        ->required()
                        ->searchable()
                        ->native(false),
                ]),
        ];
    }
}
