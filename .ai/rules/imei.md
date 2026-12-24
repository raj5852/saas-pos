---
paths:
  - app/Models/ProductImei.php
  - app/Models/Purchase.php
  - app/Models/Order.php
  - app/Models/ReturnList.php
  - app/Models/Product.php
  - app/Services/ProductDamageRecorder.php
  - app/Filament/Pages/Pos.php
  - app/Filament/Pages/AddPurchase.php
  - app/Filament/Pages/SaleEdit.php
  - app/Filament/Pages/PurchaseEdit.php
  - app/Filament/Pages/SaleReturn.php
  - app/Filament/Resources/Products/**
  - tests/Feature/ProductImeiTest.php
  - tests/Feature/PosImeiTest.php
  - tests/Feature/ProductCreateImeiTest.php
---

# IMEI

Shop `settings.has_imei` turns the feature on. Product `has_imei` is per product. An IMEI product uses the default unit, has no sub unit, and line quantity is the tag count. Opening stock on product create is 0; tags are added on purchase.

Each tag is one `product_imeis` row. Unique per shop on `(tenant_id, imei)`. A tag is 1 to 20 digits. A line can hold at most 500 tags. Unsold is `ProductImei::unsold()`: `is_sold` false and `damage_id` null.

Keep IMEI writes in the same `DB::transaction()` as stock. Purchase inserts unsold rows. POS and sale edit mark unsold rows sold. Return and sale void mark them unsold. Damage sets `damage_id`. Purchase void deletes the purchase rows through cascade. Do not update `product_imeis` outside `Purchase`, `Order`, `ReturnList`, and `ProductDamageRecorder`.

Sales, Returns, Manage Purchases, and Damages show the IMEI column and filter only when `settings.has_imei` is true. Stock **View IMEI** shows when the product `has_imei` is true and lists unsold tags.

## Verification

`php artisan test --compact tests/Feature/ProductImeiTest.php tests/Feature/PosImeiTest.php tests/Feature/ProductDamageTest.php`
