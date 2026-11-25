---
paths:
  - 'app/Http/**'
---

# Http

## Validate then persist
Pass validated() or safe() into models, never $request->all(). Authorize with policies. Keep controllers HTTP-only; do not introduce a service layer for thin Filament-backed features.

## Transactions for multi-record writes
When a controller or form-request flow writes more than one related record, wrap those writes in DB::transaction() so they commit or roll back together.
