---
paths:
  - 'app/Filament/**'
---

# Filament

## Filament 5 resources on the user panel
Register UI on the existing user panel (path /user). Create resources with make:filament-resource. Use Filament 5 folders (Resource, Pages, Schemas, Tables). Forms in Filament\Forms\Components, layout in Filament\Schemas\Components, actions in Filament\Actions only, icons via Heroicon.

## Transactions for multi-record writes
When a Filament action, page, or resource save writes more than one related record, wrap those writes in DB::transaction() so they commit or roll back together.
