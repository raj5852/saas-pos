<?php

namespace App\Filament\Superadmin\Resources\Tenants\Schemas;

use App\Models\Tenant;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

class TenantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Tenant')
                    ->icon(Heroicon::OutlinedBuildingStorefront)
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Shop name')
                            ->required()
                            ->maxLength(255)
                            ->autofocus()
                            ->columnSpanFull(),
                        DatePicker::make('end_date')
                            ->label('Subscription end date')
                            ->default(today())
                            ->native(false),
                        TextInput::make('sms_count')
                            ->label('SMS count')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(999999999)
                            ->default(0)
                            ->required(),
                        TextInput::make('ai_credit')
                            ->label('AI credit')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(999999999)
                            ->default(0)
                            ->required(),
                    ]),
                Section::make('Shop login')
                    ->description('This user signs in at /user to run the POS.')
                    ->icon(Heroicon::OutlinedKey)
                    ->columns(2)
                    ->schema([
                        TextInput::make('admin_email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->rules(fn (?Tenant $record): array => [
                                Rule::unique('users', 'email')->ignore($record?->shopUser?->id),
                            ]),
                        TextInput::make('admin_password')
                            ->label(fn (string $operation): string => $operation === 'create' ? 'Password' : 'New password')
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(fn (string $operation): ?string => $operation === 'edit'
                                ? 'Leave blank to keep the current password.'
                                : null),
                    ]),
                Section::make('Contact')
                    ->icon(Heroicon::OutlinedPhone)
                    ->columns(2)
                    ->schema([
                        TextInput::make('phone')
                            ->label('Phone')
                            ->tel()
                            ->maxLength(255),
                        TextInput::make('whatsapp_number')
                            ->label('WhatsApp number')
                            ->tel()
                            ->maxLength(32),
                        Textarea::make('note')
                            ->label('Note')
                            ->rows(3)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                        Textarea::make('address')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
