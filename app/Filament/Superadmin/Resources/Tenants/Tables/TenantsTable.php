<?php

namespace App\Filament\Superadmin\Resources\Tenants\Tables;

use App\Filament\Superadmin\Resources\Tenants\Actions\ImpersonateTenantAction;
use App\Models\Tenant;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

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
                TextColumn::make('tenantInfo.whatsapp_number')
                    ->label('WhatsApp number')
                    ->placeholder('—')
                    ->url(fn (Tenant $record): ?string => $record->tenantInfo?->whatsappUrl())
                    ->openUrlInNewTab(),
                TextColumn::make('tenantInfo.note')
                    ->label('Note')
                    ->placeholder('—')
                    ->wrap()
                    ->limit(80),
                TextColumn::make('end_date')
                    ->label('Subscription end')
                    ->date()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('available_days')
                    ->label('Available day')
                    ->state(fn (Tenant $record): ?int => $record->availableDays())
                    ->placeholder('—')
                    ->numeric()
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        $direction = $direction === 'desc' ? 'desc' : 'asc';

                        return $query->orderBy('end_date', $direction);
                    }),
                TextColumn::make('setting.sms_count')
                    ->label('SMS count')
                    ->numeric()
                    ->placeholder('—')
                    ->sortable()
                    ->summarize(Sum::make()),
                TextColumn::make('setting.ai_credit')
                    ->label('AI credit')
                    ->numeric()
                    ->placeholder('—')
                    ->sortable()
                    ->summarize(Sum::make()),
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
