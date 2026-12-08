---
paths:
  - 'app/Providers/Filament/**'
---

# Providers Filament

## Single user Filament panel
This app has one default Filament panel: UserPanelProvider, id user, path user, login enabled. The panel fallback primary is Amber. After the session starts, ApplyTenantPrimaryColor registers the logged-in shop's settings.primary_color as primary. A guest and the superadmin panel stay Amber. Discover resources, pages, and widgets under app/Filament. Do not add another panel unless asked.
