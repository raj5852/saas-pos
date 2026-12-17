---
paths:
  - 'app/Providers/Filament/**'
---

# Providers Filament

## Single user Filament panel
This app has one default Filament panel: UserPanelProvider, id user, path user, login enabled. The panel fallback primary is Amber. Both panels default to light mode; the theme switcher still lets a user choose dark. The shop login page uses `App\Filament\Auth\Login`: a brand panel beside the Filament form, with the guest language switch. After the session starts, ApplyTenantPrimaryColor registers the logged-in shop's settings.primary_color as primary. A guest and the superadmin panel stay Amber. Auth middleware `RedirectIfSubscriptionExpired` runs after authentication and before `RedirectToAccessiblePage`, and is Livewire-persistent. It sends an expired shop to the subscription page and lets logout through. Discover resources, pages, and widgets under app/Filament. Do not add another panel unless asked. The shop panel registers the PWA manifest and service worker so it can be installed. The superadmin panel does not.
