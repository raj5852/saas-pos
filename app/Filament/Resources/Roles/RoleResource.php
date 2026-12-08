<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\Pages\ViewRole;
use App\Models\Role;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource as ShieldRoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Unique;

class RoleResource extends ShieldRoleResource
{
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make()
                    ->schema([
                        Section::make()
                            ->schema([
                                TextInput::make('name')
                                    ->label(__('filament-shield::filament-shield.field.name'))
                                    ->unique(
                                        ignoreRecord: true,
                                        modifyRuleUsing: fn (Unique $rule): Unique => $rule->where(
                                            Utils::getTenantModelForeignKey(),
                                            Auth::user()?->tenant_id,
                                        ),
                                    )
                                    ->required()
                                    ->maxLength(255),

                                Hidden::make('guard_name')
                                    ->default(Utils::getFilamentAuthGuard()),

                                Select::make(config('permission.column_names.team_foreign_key'))
                                    ->label(__('filament-shield::filament-shield.field.team'))
                                    ->placeholder(__('filament-shield::filament-shield.field.team.placeholder'))
                                    ->default(Filament::getTenant()?->id)
                                    ->options(fn (): array => in_array(Utils::getTenantModel(), [null, '', '0'], true) ? [] : Utils::getTenantModel()::pluck('name', 'id')->toArray())
                                    ->visible(fn (): bool => static::shield()->isCentralApp() && Utils::isTenancyEnabled())
                                    ->dehydrated(fn (): bool => static::shield()->isCentralApp() && Utils::isTenancyEnabled()),
                                static::getSelectAllFormComponent(),
                            ])
                            ->columns([
                                'sm' => 2,
                                'lg' => 3,
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
                static::getShieldFormComponents(),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function getPageOptions(): array
    {
        return collect(FilamentShield::getPages())
            ->flatMap(function (array $page, string $pageClass): array {
                return collect($page['permissions'])
                    ->map(function (string $label) use ($pageClass): string {
                        if (filled($label)) {
                            return $label;
                        }

                        $navigationLabel = $pageClass::getNavigationLabel();

                        return $navigationLabel instanceof Htmlable
                            ? $navigationLabel->toHtml()
                            : (string) $navigationLabel;
                    })
                    ->all();
            })
            ->all();
    }

    public static function table(Table $table): Table
    {
        $table = parent::table($table);
        $table->getColumn('guard_name')?->hidden();

        return $table
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Role $record): bool => $record->name !== Role::OWNER),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $tenantId = Auth::user()?->tenant_id;

        if ($tenantId === null) {
            return $query;
        }

        return $query
            ->where(
                $query->getModel()->qualifyColumn((string) config('permission.column_names.team_foreign_key')),
                $tenantId,
            )
            ->where($query->getModel()->qualifyColumn('name'), '!=', Role::OWNER);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'view' => ViewRole::route('/{record}'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
