<?php

namespace App\Filament\Resources\Units\Schemas;

use App\Models\Unit;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('unit_name')
                    ->columnSpanFull()
                    ->required()
                    ->maxLength(255)
                    ->live(debounce: 500),

                Section::make(__('Subunit'))
                    ->description(__('Fill this only when this unit is a subunit of another unit.'))
                    ->columnSpanFull()
                    ->columns(3)
                    ->collapsed()
                    ->schema([
                        Select::make('related_to_unit')
                            ->label(__('Related unit'))
                            ->options(fn (?Model $record) => Unit::query()
                                ->when(
                                    $record?->getKey(),
                                    fn (Builder $query, int|string $id): Builder => $query->whereKeyNot($id),
                                )
                                ->pluck('unit_name', 'id'))
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required(fn (Get $get): bool => filled($get('operator')) || filled($get('related_by_value'))),
                        Select::make('operator')
                            ->options([
                                '*' => '*',
                            ])
                            ->live()
                            ->required(fn (Get $get): bool => filled($get('related_to_unit')) || filled($get('related_by_value'))),
                        TextInput::make('related_by_value')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->live(debounce: 500)
                            ->required(fn (Get $get): bool => filled($get('related_to_unit')) || filled($get('operator'))),
                        TextEntry::make('subunit_preview')
                            ->label(__('Preview'))
                            ->state(function (Get $get): string {
                                $relatedUnitName = filled($get('related_to_unit'))
                                    ? Unit::query()->whereKey($get('related_to_unit'))->value('unit_name')
                                    : null;

                                return Unit::formatSubunitPreview(
                                    $get('unit_name'),
                                    $relatedUnitName,
                                    $get('operator'),
                                    $get('related_by_value'),
                                ) ?? __('Fill the subunit fields to see the conversion.');
                            })
                            ->columnSpanFull(),
                    ]),
            ])
            ->columns(3);
    }
}
