<?php

namespace App\Filament\Pages\Schemas;

use App\Enums\BarcodeType;
use App\Enums\InvoiceDesign;
use App\Enums\InvoiceLogoType;
use App\Enums\PanelColor;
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
                        Tab::make('General')
                            ->icon(Heroicon::OutlinedBuildingStorefront)
                            ->schema(self::generalSchema()),
                        Tab::make('Order SMS')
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
            Section::make('Company Details')
                ->columns(2)
                ->schema([
                    FileUpload::make('logo')
                        ->label('Logo')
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
                        ->label('Company name')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->label('Email address')
                        ->email()
                        ->maxLength(255),
                    TextInput::make('phone')
                        ->label('Phone')
                        ->tel()
                        ->maxLength(30),
                    Textarea::make('address')
                        ->label('Address')
                        ->rows(3)
                        ->maxLength(1000)
                        ->columnSpanFull(),
                ]),
            Section::make('Invoice Settings')
                ->columns(2)
                ->schema([
                    Select::make('invoice_logo_type')
                        ->label('Invoice logo type')
                        ->options(InvoiceLogoType::class)
                        ->required()
                        ->native(false),
                    Select::make('invoice_design')
                        ->label('Invoice design')
                        ->options(InvoiceDesign::class)
                        ->required()
                        ->native(false),
                ]),
            Section::make('Barcode Settings')
                ->schema([
                    Select::make('barcode_type')
                        ->label('Barcode type')
                        ->options(BarcodeType::class)
                        ->required()
                        ->native(false),
                ]),
            Section::make('Other Settings')
                ->columns(2)
                ->schema([
                    TextInput::make('low_stock_quantity')
                        ->label('Low stock quantity')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->required(),
                    TextInput::make('currency')
                        ->label('Currency')
                        ->required()
                        ->maxLength(10),
                ]),
            Section::make('Appearance')
                ->schema([
                    Select::make('primary_color')
                        ->label('Panel color')
                        ->options(PanelColor::options())
                        ->allowHtml()
                        ->required()
                        ->searchable()
                        ->native(false),
                ]),
        ];
    }
}
