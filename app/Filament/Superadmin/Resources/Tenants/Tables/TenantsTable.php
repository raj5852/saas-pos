<?php

namespace App\Filament\Superadmin\Resources\Tenants\Tables;

use App\Filament\Superadmin\Resources\Tenants\Actions\ImpersonateTenantAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TenantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Shop name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('shopUser.email')
                    ->label('Login email')
                    ->searchable(),
                TextColumn::make('end_date')
                    ->label('Subscription end')
                    ->date()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('users_count')
                    ->label('Users')
                    ->counts('users')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->filters([
                //
            ])
            ->recordActions([
                ImpersonateTenantAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
