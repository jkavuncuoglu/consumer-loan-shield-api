---
apply: always
---

# Rule: Laravel DDD & Hexagonal Architecture (Backend)

description: >
Enforce Domain-Driven Design, Hexagonal architecture, and best practices for Laravel projects.
Ensures thin controllers, persistence-agnostic domain, clear folder structure, proper service providers,
and mapping of business logic into Application layer.

rules:

folder_structure:
- path: "app/Domain/*/Domain"
must_contain: ["Entities", "ValueObjects", "DomainServices", "Aggregates", "DomainEvents", "RepositoryInterfaces"]
- path: "app/Domain/*/Application"
must_contain: ["UseCases", "Commands", "Handlers", "DTOs", "ApplicationEvents"]
- path: "app/Domain/*/Infrastructure"
must_contain: ["Repositories", "ACLs", "ExternalClients", "Integrations", "Migrations"]
- path: "app/Domain/*/Presentation"
must_contain: ["Controllers", "HttpRequests", "Resources", "CLICommands", "Jobs"]

domain_layer:
must_be: "plain_php_classes"
forbidden_inheritance: ["Eloquent", "Model"]
forbidden_logic: ["persistence", "DB queries"]

infrastructure_layer:
allowed_classes: ["Eloquent models", "Repositories", "Mappers", "External clients"]
responsibilities:
- "Map Eloquent models to Domain objects"
- "Handle persistence"

controllers_handlers:
must_be: "thin"
allowed_logic: "mapping RequestDTO <-> Application Command/Query, mapping Result <-> ResponseDTO"
forbidden_logic: "business rules, direct persistence, domain mutations"

application_use_case:
must_handle: "all business rules removed from controller"
responsibilities:
- "Orchestrate Domain objects and Aggregates"
- "Emit Domain Events as needed"
- "Persist changes via Domain Repository interfaces"
must_produce: ["Command/Query objects", "DTOs for input/output", "Updated Domain state via Aggregates"]

repositories:
interface_location: "Domain"
implementation_location: "Infrastructure"

domain_events:
type: "plain_php_objects"
subscribed_by: "Application layer"
dispatched_by: "Infrastructure"

service_provider:
required: true
for_each_context: true
filename_pattern: "*ServiceProvider.php"
must_register:
- "Migrations from Infrastructure/Migrations"
- "Commands from Presentation/Console/Commands"
- "Application Services, Domain Services, Event Handlers"
- "Optional: Observers, Policies, Routes"

mapping_rules:
description: "All persistence-to-domain conversions must go through explicit mappers"
example: |
$domainCustomer = CustomerMapper::fromModel($eloquentCustomer);
$eloquentCustomer = CustomerMapper::toModel($domainCus
