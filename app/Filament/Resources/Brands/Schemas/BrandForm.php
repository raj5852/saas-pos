<?php

namespace App\Filament\Resources\Brands\Schemas;

use App\Models\Brand;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BrandForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->autofocus()
                    ->scopedUnique(Brand::class, ignoreRecord: true),
                FileUpload::make('logo')
                    ->label(__('Brand logo'))
                    ->image()
                    ->disk('public')
                    ->directory('brands')
                    ->visibility('public')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(6048)
                    ->optimize('webp')
                    ->resize(50),
                Textarea::make('descriptin')
                    ->label(__('Description'))
                    ->rows(4)
                    ->maxLength(2000)
                    ->columnSpanFull(),
            ]);
    }
}
