---
paths:
  - 'database/migrations/**'
---

# Migrations

## Anonymous migrations and foreign keys
Use anonymous migrations. Name tables plural snake_case. Add foreignId()->constrained() with an explicit on-delete action. Do not reference Eloquent models inside migrations.
