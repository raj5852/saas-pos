---
paths:
  - 'app/Services/ProductDamageRecorder.php'
  - 'app/Models/Damage.php'
  - 'app/Models/PurchaseDetail.php'
  - 'app/Filament/Resources/Damages/**'
  - 'tests/Feature/ProductDamageTest.php'
---

# Product damage

All damage writes and deletes go through `ProductDamageRecorder`. Never decrement `product_inventories` or mutate `purchase_details` batch columns elsewhere.

## Batch columns on purchase_details

- `available_main_sub_qty`: remaining sellable/damageable qty from this purchase line (smallest unit).
- `damage_main_sub_qty`: cumulative qty damaged from this line.
- On new `PurchaseDetail`, `available_main_sub_qty` is set from `quantity_in_sub_units` in the model `creating` hook.

## Record flow

1. Reject if `main_sub_qty` exceeds inventory `available_stock`.
2. FIFO allocation: lines for the product with `available_main_sub_qty > 0`, oldest purchase first (`purchases.date`, `purchases.id`, `purchase_details.id`). Store each slice on `damages.purchase_detail_allocations`.
3. Update inventory damaged/available totals and display text.

If batch lines exist but cannot cover the full damage qty, throw. If there are no batch lines with stock, only inventory is updated (legacy path).

An IMEI product requires unsold tags. Quantity is the tag count. Allocation uses those tags’ purchase batches, `damages.imeis` stores the tags, and each matching `product_imeis` row gets that `damage_id`.

## Delete flow

`deleteRecord()` reverses allocations using stored JSON, then inventory, then deletes the damage row. For an IMEI damage it also clears `damage_id` on those rows. Refuse when a damaged IMEI is no longer on this entry. Filament delete actions on list and edit must call this method.

## Verification

`php artisan test --compact tests/Feature/ProductDamageTest.php`