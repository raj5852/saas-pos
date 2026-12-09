<?php

namespace App\Filament\Resources\Accounts;

use App\Filament\Concerns\TranslatesNavigation;
use App\Filament\Concerns\TranslatesResourceLabels;
use App\Filament\Resources\Accounts\Pages\AccountHistory;
use App\Filament\Resources\Accounts\Pages\CreateAccount;
use App\Filament\Resources\Accounts\Pages\EditAccount;
use App\Filament\Resources\Accounts\Pages\ListAccounts;
use App\Filament\Resources\Accounts\Schemas\AccountForm;
use App\Filament\Resources\Accounts\Tables\AccountsTable;
use App\Models\Account;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AccountResource extends Resource
{
    use TranslatesNavigation;
    use TranslatesResourceLabels;

    protected static ?string $model = Account::class;

    protected static ?string $recordRouteKeyName = 'uuid';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return AccountForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AccountsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAccounts::route('/'),
            'history' => AccountHistory::route('/{record}/history'),
            // 'create' => CreateAccount::route('/create'),
            // 'edit' => EditAccount::route('/{record}/edit'),
        ];
    }
}
