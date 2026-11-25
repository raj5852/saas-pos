---
paths:
  - 'app/Models/*.php'
---

# Models

## Model attributes and casts
Declare mass-assignment and hidden attributes with #[Fillable] and #[Hidden]. Define types in casts(): array, not $casts. Add relationship methods with concrete return types and reusable filters as #[Scope] methods.
