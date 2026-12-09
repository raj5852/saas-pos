<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Superadmin\Pages\Dashboard as SuperadminDashboard;
use App\Http\Middleware\ApplyTenantLocale;
use App\Http\Middleware\ApplyTenantPrimaryColor;
use App\Http\Middleware\RedirectToAccessiblePage;
use App\Models\User;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Infolists\Components\Entry;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Filters\BaseFilter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class UserPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        $translate = function (object $component): void {
            if (method_exists($component, 'translateLabel')) {
                $component->translateLabel();
            }
        };

        Column::configureUsing($translate);
        BaseFilter::configureUsing($translate);
        Field::configureUsing($translate);
        Action::configureUsing($translate);
        Entry::configureUsing($translate);
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('user')
            ->path('user')
            ->viteTheme('resources/css/filament/user/theme.css')
            ->login()
            ->homeUrl(fn (): string => User::panelHomeUrl())
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                ApplyTenantPrimaryColor::class,
                ApplyTenantLocale::class,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make()->label(fn (): string => __('Sale & Purchase')),
                NavigationGroup::make()->label(fn (): string => __('Product Information')),
                NavigationGroup::make()->label(fn (): string => __('People')),
                NavigationGroup::make()->label(fn (): string => __('Expenses')),
                NavigationGroup::make()->label(fn (): string => __('Promotion')),
                NavigationGroup::make()->label(fn (): string => __('Reports')),
                NavigationGroup::make()->label(fn (): string => __('Setting & Customize')),
            ])
            ->profile()
            ->userMenuItems([
                Action::make('leaveImpersonation')
                    ->label(fn (): string => __('Back to superadmin'))
                    ->icon(Heroicon::OutlinedArrowLeftEndOnRectangle)
                    ->visible(fn (): bool => User::isImpersonating())
                    ->action(function (): void {
                        try {
                            User::leaveImpersonation();
                        } catch (AuthorizationException) {
                            return;
                        }

                        redirect(SuperadminDashboard::getUrl(panel: 'superadmin'));
                    }),
            ])
            ->maxContentWidth(Width::Full)
            ->globalSearch(false)
            ->authMiddleware([
                Authenticate::class,
                RedirectToAccessiblePage::class,
            ])
            ->plugin(
                FilamentShieldPlugin::make()
                    ->navigationGroup(fn (): string => __('Setting & Customize'))
                    ->navigationSort(1)
                    ->navigationLabel(fn (): string => __('Roles')),
            );
    }
}
