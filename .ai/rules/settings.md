---
paths:
  - app/Models/Setting.php
  - app/Filament/Pages/Settings.php
  - app/Filament/Pages/Schemas/SettingForm.php
---

# Settings

One `settings` row per tenant. `Setting::current()` loads that row and creates it when missing. Do not seed company details. `tenant_id` is unique and is not fillable.

The Settings page edits that row. Logo is a public image, optimized and stored as webp. Invoice logo type is `logo`, `name`, or `both`. Invoice design is `a4` or `pos_printer`. Barcode type is `single` or `a4`. Low stock quantity is a non-negative integer. Currency defaults to `BDT`.

The A4 previews at `/a4-invoice` and `/a4-invoice-barcode` read company name, logo, email, phone, address, invoice logo type, and currency from this row. Line items on those pages are sample data for the layout.
