<?php

namespace App\Filament\Superadmin\Resources\Tenants\Actions;

use App\Filament\Pages\Dashboard;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;

class ImpersonateTenantAction
{
    public static function make(): Action
    {
        return Action::make('impersonate')
            ->label('Impersonate')
            ->icon(Heroicon::OutlinedArrowRightEndOnRectangle)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Impersonate shop user')
            ->modalDescription('Open the shop panel signed in as this tenant\'s login user.')
            ->hidden(fn (Tenant $record): bool => $record->shopUser === null)
            ->action(function (Tenant $record): void {
                /** @var User|null $superadmin */
                $superadmin = auth()->user();
                $shopUser = $record->shopUser;

                if ($superadmin === null || $shopUser === null) {
                    Notification::make()
                        ->title('Cannot impersonate')
                        ->body('This tenant has no shop login user yet.')
                        ->danger()
                        ->send();

                    return;
                }

                try {
                    $superadmin->impersonateShopUser($shopUser);
                } catch (AuthorizationException $exception) {
                    Notification::make()
                        ->title('Cannot impersonate')
                        ->body($exception->getMessage())
                        ->danger()
                        ->send();

                    return;
                }

                redirect(Dashboard::getUrl(panel: 'user'));
            });
    }
}
