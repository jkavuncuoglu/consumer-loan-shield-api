---
apply: always
---

# Rule: Laravel Mapping (DDD/Hexagonal)

- Domain uses plain PHP classes.
- Eloquent models live in Infrastructure and map to Domain via mappers.
- Controllers call Application services only.
- No business logic in migrations, seeders, or models.
