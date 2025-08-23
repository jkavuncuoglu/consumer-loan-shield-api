---
apply: always
---

# Rule: Domain-Driven Design in Laravel (Global)

## Purpose

All AI-generated or refactored Laravel code MUST adhere to Domain-Driven Design (DDD) principles.  
All files live inside the **Domain** namespace, organized by Bounded Contexts.  
No business logic is allowed in framework defaults; everything passes through Domain.

---

## Folder Structure

- `app/Domain/<Context>/Domain/...` → Entities, Value Objects, Domain Services, Aggregates, Domain Events, Repository Interfaces
- `app/Domain/<Context>/Application/...` → Use Cases, Commands, Handlers, DTOs, Application Events
- `app/Domain/<Context>/Infrastructure/...` → Repositories (Eloquent/DB), ACLs, External Clients, Integrations
- `app/Domain/<Context>/Presentation/...` → Controllers, HTTP Requests, Resources, CLI Commands, Jobs

All Laravel framework features (Controllers, Commands, Migrations, Seeders, Factories, etc.) are scoped **under the Domain**.

---

## Architectural Rules

- **Entities/Value Objects**: Must be persistence-agnostic. No Eloquent inheritance.
- **Aggregates**: Business invariants enforced inside. Mutations only via Aggregate methods.
- **Repositories**: Interfaces in Domain. Implementations (Eloquent/DB) in Infrastructure.
- **Domain Events**: Plain PHP objects. Application layer subscribes, Infrastructure dispatches.
- **Controllers & Commands**: Thin, mapping-only (RequestDTO ⇄ Application Command/Query). Never contain business logic.
- **Migrations/Seeders**: Placed inside the Domain context (not global `database/migrations`). Loaded via a ServiceProvider.
- **Ubiquitous Language**: All class, method, and variable names must align with the domain glossary.

---

## Service Provider Rule

Each bounded context MUST define a `DomainServiceProvider` that:

- Registers **migrations** from `app/Domain/<Context>/Infrastructure/Migrations`
- Registers **commands** from `app/Domain/<Context>/Presentation/Console/Commands`
- Registers **services** (Application services, Domain Services, Event Handlers)
- Optionally registers observers, policies, routes (if needed)

### Example: `app/Domain/Customer/CustomerServiceProvider.php`

```php
<?php

namespace App\Domain\Customer;

use Illuminate\Support\ServiceProvider;

class CustomerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bind interfaces to implementations
        $this->app->bind(
            \App\Domain\Customer\Domain\Repositories\CustomerRepository::class,
            \App\Domain\Customer\Infrastructure\Repositories\EloquentCustomerRepository::class
        );
    }

    public function boot(): void
    {
        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/Infrastructure/Migrations');

        // Load commands
        $this->commands([
            \App\Domain\Customer\Presentation\Console\Commands\RegisterCustomerCommand::class,
        ]);

        // Load routes (if context owns APIs)
        $this->loadRoutesFrom(__DIR__ . '/Presentation/Http/routes.php');
    }
}
```
