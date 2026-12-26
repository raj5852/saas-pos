<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Filament\Superadmin\Pages\Dashboard as SuperadminDashboard;
use App\Http\Middleware\ApplyTenantLocale;
use App\Http\Middleware\ApplyTenantPrimaryColor;
use App\Http\Middleware\RedirectIfSubscriptionExpired;
use App\Http\Middleware\RedirectToAccessiblePage;
use App\Models\User;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Actions\Action;
use Filament\Enums\ThemeMode;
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
use Filament\Support\Facades\FilamentView;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Filters\BaseFilter;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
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

        FilamentView::registerRenderHook(
            PanelsRenderHook::USER_MENU_BEFORE,
            fn (): string => filament()->getId() === 'user'
                ? view('filament.hooks.topbar-appearance')->render()
                : '',
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::SIMPLE_LAYOUT_START,
            fn (): string => view('filament.hooks.login-aside')->render(),
            scopes: [Login::class],
        );
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('user')
            ->path('user')
            ->viteTheme('resources/css/filament/user/theme.css')
            ->favicon(asset('images/logo-png-for-fav.ico'))
            ->brandLogo(fn (): string => asset('images/logo.jpg'))
            ->brandLogoHeight('2rem')
            ->login(Login::class)
            ->homeUrl(fn (): string => User::panelHomeUrl())
            ->defaultThemeMode(ThemeMode::Light)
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
                ApplyTenantPrimaryColor::class,
                ApplyTenantLocale::class,
                DispatchServingFilamentEvent::class,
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
                Action::make('installApp')
                    ->label(fn (): string => __('Install app'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->extraAttributes([
                        'id' => 'shop-install-app',
                    ])
                    ->actionJs('window.shopInstallApp()'),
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
                RedirectIfSubscriptionExpired::class,
                RedirectToAccessiblePage::class,
            ])
            ->persistentMiddleware([
                ApplyTenantPrimaryColor::class,
                RedirectIfSubscriptionExpired::class,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render('@PwaHead'),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => Blade::render('@RegisterServiceWorkerScript').view('filament.hooks.pwa-install')->render(),
            )
            ->plugin(
                FilamentShieldPlugin::make()
                    ->navigationGroup(fn (): string => __('Setting & Customize'))
                    ->navigationSort(1)
                    ->navigationLabel(fn (): string => __('Roles')),
            );
    }
}
