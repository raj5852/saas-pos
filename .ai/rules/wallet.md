---
paths:
  - app/Models/Customer.php
  - app/Models/Supplier.php
  - app/Models/SupplierLedger.php
  - app/Models/CustomerLedger.php
  - app/Models/Account.php
  - app/Filament/Resources/Customers/**
  - app/Filament/Resources/Suppliers/**
  - app/Filament/Pages/Pos.php
  - app/Filament/Pages/CustomerLedgers.php
  - app/Filament/Pages/SupplierLedgers.php
  - database/seeders/CustomerSeeder.php
  - database/seeders/SupplierSeeder.php
---

# Customer and supplier wallet

The column is `wallet_balance` `decimal(12, 2)` on `customers` and `suppliers`. Do not add `opening_receivable` or `opening_payable` columns back.

One sign rule for both tables: positive means money coming to the shop, negative means money the shop must pay, zero means no opening balance.

- Customer: positive = বাকি (customer owes the shop), negative = অগ্রিম (shop owes the customer).
- Supplier: negative = বাকি (shop owes the supplier), positive = অগ্রিম (supplier owes the shop).

Save with `Customer::walletBalance($moneyIn, $moneyOut)` or `Supplier::walletBalance($moneyIn, $moneyOut)` (`moneyIn - moneyOut`, rounded 2dp). Do not store both directions.

Creating a customer or supplier sets `uuid` from `get_uuid()` when it is still blank. `uuid` is not fillable. `CustomerSeeder` and `SupplierSeeder` set `uuid` themselves because seeding turns model events off.

Create forms keep two positive inputs named `opening_receivable` and `opening_payable`. They are UI only: `dehydrated(false)`, hidden on edit. `CreateCustomer` and `CreateSupplier` read raw state and store `wallet_balance`. POS new-customer uses the same method.

Tables show `openingWalletLabel()` and `openingWalletColor()`. Never show the raw minus sign. বাকি is `danger`, অগ্রিম is `success`, zero is `—` / `gray`.

The table action `manageWallet` uses one payment type and one amount. Stored values stay `received` (money in, positive) and `pay` (money out, negative). The select label is `Payment type`. Visible options are `Cash receive` and `Cash pay`, with who pays in Bangla: customer `received` = কাস্টমার দেবে and `pay` = দোকান দেবে; supplier `received` = সাপ্লায়ার দেবে and `pay` = দোকান দেবে. Prefill the current type with `walletPaymentForm()` and leave the amount at `0`. Save both modals through the account: `Account::settleCustomerWallet()` and `Account::settleSupplierWallet()`. Cash receive lowers the signed balance. For a customer, that cash first pays unpaid sales, oldest `orders.date` then `orders.id`, through `Order::payDue()`. Only the leftover lowers the wallet. No leftover leaves the wallet unchanged and writes no wallet row. Cash pay raises the signed balance and does not change sale due. For a supplier, that cash first pays unpaid purchases, oldest `purchases.date` then `purchases.id`, through `Purchase::payDue()`. Only the leftover raises the wallet. No leftover leaves the wallet unchanged and writes no wallet row. Supplier Cash receive does not change purchase due. A customer বাকি falls when the customer pays and an অগ্রিম falls when the shop pays. A supplier বাকি falls when the shop pays and an অগ্রিম falls when the supplier pays. The movement can flip the side. Amount `0` leaves the balance unchanged and writes no account transition. An amount above `0` requires an account: cash pay stores `spent` and lowers `current_balance`; cash receive stores `received` and raises `current_balance`. The transition morph points at the customer or supplier. An optional note on that modal is stored on the transition. A supplier cash pay also writes a `payment` ledger row with debit. A supplier cash receive writes a `receipt` ledger row with credit. A customer cash receive writes a `receipt` ledger row with debit. A customer cash pay writes a `payment` ledger row with credit. That ledger morph points at the account transition. Amount `0` writes no ledger row. Do not show a minus sign in the modal.

Creating a supplier writes one `supplier_ledgers` row from the saved `wallet_balance` through `recordOpeningLedger()`. Opening payable is `credit`. Opening receivable is `debit`. Type is `opening`. A zero balance writes no row. Both form amounts are netted into that one row. `SupplierSeeder` calls `recordOpeningLedger()` after each supplier. The seeder sets `tenant_id` on the supplier and the ledger. `recordOpeningLedger()` does not set `tenant_id`.

`supplier_ledgers` is the supplier statement. Columns are `date`, `supplier_id`, `type` (`purchase`, `payment`, `receipt`, `wallet`), `debit`, `credit`, `balance`, optional `note`, and a nullable `ledgerable` morph. Debit is money the shop pays. Credit is a purchase that increases বাকি. A `wallet` row is the supplier advance used on a bill: debit is that amount, credit is 0, and the stored balance stays equal to the previous row. Fill one side per row. Do not store particulars text. Store `balance` on the row as the previous balance plus credit minus debit, except a `wallet` row keeps the previous balance. Positive is বাকি, negative is অগ্রিম. The page reads that stored value. The index is `(tenant_id, supplier_id, date, id)`. The supplier row action Ledger opens `/user/supplier-ledger` with that supplier's `uuid` in the filter. The sidebar Supplier ledger page shows no rows until a supplier is selected. A selected supplier lists that supplier's rows ordered by `date` then `id`. Particulars come from `particulars()`.

Creating a customer writes one `customer_ledgers` row from the saved `wallet_balance` through `recordOpeningLedger()`. Opening বাকি is `credit`. Opening অগ্রিম is `debit`. Type is `opening`. A zero balance writes no row. Both form amounts are netted into that one row. `CustomerSeeder` calls `recordOpeningLedger()` after each customer. The seeder sets `tenant_id` on the customer and the ledger. `recordOpeningLedger()` does not set `tenant_id`.

`customer_ledgers` is the customer statement. Columns are `date`, `customer_id`, `type` (`sale`, `payment`, `receipt`, `return`, `wallet`), `debit`, `credit`, `balance`, optional `note`, and a nullable `ledgerable` morph. Debit is money the customer pays. Credit increases বাকি. A `return` row debits the returned sale total and moves the running balance down. A `wallet` row is the customer advance used on a sale: debit is that amount, credit is 0, and the stored balance stays equal to the previous row. Voiding a sale appends a `sale` debit of the receivable, a `payment` credit for each cash receipt removed from the account, and a `wallet` row with debit 0 and credit 0 when that used advance is subtracted from `wallet_balance`. Old rows stay. Fill one side per row. Do not store particulars text. Store `balance` on the row as the previous balance plus credit minus debit, except a `wallet` row keeps the previous balance. Positive is বাকি, negative is অগ্রিম. The page reads that stored value. The index is `(tenant_id, customer_id, date, id)`. The customer row action Ledger opens `/user/customer-ledger` with that customer's `uuid` in the filter. The sidebar Customer ledger page shows no rows until a customer is selected. A selected customer lists that customer's rows ordered by `date` then `id`. Particulars come from `particulars()`.

Test: `tests/Feature/OpeningWalletTest.php`, `tests/Feature/AccountTransitionTest.php`, `tests/Feature/SupplierLedgerTest.php`, and `tests/Feature/CustomerLedgerTest.php`.
