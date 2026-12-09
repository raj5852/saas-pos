---
paths:
  - app/Models/Setting.php
  - app/Filament/Pages/Settings.php
  - app/Filament/Pages/Schemas/SettingForm.php
---

# Settings

One `settings` row per tenant. `Setting::current()` loads that row and creates it when missing (default enums and `BDT`). `SettingSeeder` seeds demo company fields for `DatabaseSeeder` only. `tenant_id` is unique and is not fillable. `last_purchase_bill_no` and `last_invoice_no` are internal counters, not fillable and not on the Settings form. `Setting::allocatePurchaseBillNo()` and `Setting::allocateInvoiceNo()` lock the row and store the next number. The next number is one higher than the larger of the counter and the tenant’s highest existing bill or invoice, so a deleted document number is not issued again.

The Settings page edits that row. Logo is a public image, optimized and stored as webp under `settings/` on the `public` disk. Replacing or clearing the logo, or deleting the settings row, removes the previous file via `PurgesPublicUpload` on `Setting`. Invoice logo type is `logo`, `name`, or `both`. Invoice design is `a4` or `pos_printer`. Low stock quantity is a non-negative integer. Currency defaults to `BDT`. `Setting::currencyName()` returns that name, or `BDT` when the shop has no row or nobody is logged in. It reads the column once per request and does not create a settings row. `money()` appends that name (`1,000.00 BDT`). A zero from `money()` stays `—`. Panel color (`primary_color`) is one of the Filament palettes and defaults to `amber`. The Settings select shows each palette as a swatch plus its name (`PanelColor::optionLabel()`, `allowHtml()`). The HTML is built only from those palettes. `Setting::currentPrimaryPalette()` returns that shop's palette, or Amber when there is no shop user or the stored value is not a palette. `ApplyTenantPrimaryColor` registers it as the user panel primary color after the session starts. Saving a different panel color redirects back to Settings so the page CSS reloads. `locale` is `en` or `bn` and defaults to `en`. `Setting::locale()` returns that shop's locale, or `en` when nobody is logged in or the stored value is unknown. It reads the column once per shop per request and does not create a settings row. `ApplyTenantLocale` sets the application and Carbon locale from it on the user panel. Saving a different language redirects back to Settings. User-panel pages, tables, forms, invoices, and reports are translated from `lang/en.json` and `lang/bn.json`. The superadmin panel stays English. Existing Bangla wallet wording is left as written.

Saved purchases at `a4-invoice.show` use `invoice_design`: `a4invoice`, or `pos-invoice` for an 80mm receipt. There is no sample preview route.
