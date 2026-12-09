---
paths:
  - 'app/**/*.php'
---

# App

## Stay on the Laravel skeleton
Keep the default Laravel 13 layout. Do not add Actions, Services, Repositories, DTOs, or module folders unless the user asks. Put domain data on Eloquent models and UI in Filament. Query Eloquent in models and Filament resources.

## Global helpers
Global functions live in `app/helper.php`, autoloaded from `composer.json`. Guard each new function with `function_exists`. Format an amount with `money()`, which appends `Setting::currencyName()`. Build a customer or supplier public id with `get_uuid()`.

## Transactions for multi-record writes
When a business operation creates, updates, or deletes more than one related record, wrap the writes in DB::transaction() (or Model::query()->getConnection()->transaction()) so they commit or roll back together. Do not leave partial writes if a later step fails.
