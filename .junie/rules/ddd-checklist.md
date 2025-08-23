---
apply: always
---

# ✅ Domain-Driven Design Global Checklist

### 📦 Bounded Contexts

- [ ] Is the code explicitly assigned to a **Bounded Context**?
- [ ] Are **Ubiquitous Language** terms used consistently in naming?
- [ ] Does each bounded context avoid leaking internal models into others?

---

### 🧩 Domain Layer

- [ ] Are **Entities and Value Objects** persistence-agnostic (no ORM annotations or DB calls)?
- [ ] Are **Aggregates** enforcing invariants and exposing only meaningful methods?
- [ ] Are **Domain Services** used only for behaviors that don’t belong to a single entity?
- [ ] Are **Domain Events** created and raised on state changes?

---

### ⚙️ Application Layer

- [ ] Are **Use Cases** (Commands/Queries/Handlers) implemented here, not in Controllers/Jobs?
- [ ] Does the Application layer **orchestrate** domain logic without containing business rules?
- [ ] Are **DTOs** used for inputs/outputs instead of exposing Entities directly?
- [ ] Are **Application Events** or Handlers kept isolated from the Domain?

---

### 🔌 Infrastructure Layer

- [ ] Are Repositories implemented here, with **interfaces defined in Domain**?
- [ ] Are integrations with DB, APIs, or external services shielded behind **Anti-Corruption Layers (ACLs)**?
- [ ] Is framework-specific code (Eloquent, Spring, HTTP clients, etc.) isolated in Infrastructure?

---

### 🌐 Adapters / Interfaces

- [ ] Are Controllers, CLI Commands, and UI Adapters **thin**, delegating to Application services?
- [ ] Are external models mapped to **Domain DTOs or Value Objects** before use?
- [ ] Are routes/endpoints isolated in Adapter/Presentation layer?

---

### 📚 Cross-Cutting Concerns

- [ ] Are validation and mapping handled **outside** the Domain (DTOs, mappers, policies)?
- [ ] Are external events and commands translated via ACLs before reaching Domain?
- [ ] Is logging, monitoring, and error handling kept at Infrastructure/Adapter level, not Domain?

---

### ❌ Anti-Patterns to Avoid

- [ ] No **anemic domain models** (i.e., Entities with only getters/setters).
- [ ] No business logic in Controllers, Jobs, or Repositories.
- [ ] No shared global models across contexts.
- [ ] No direct use of ORM entities in Domain or Application layers.

---

### 📝 Final Output Check

- [ ] Did the output clearly state the **Bounded Context**?
- [ ] Did it specify which **layer** each file belongs to (Domain, Application, Infrastructure, Adapter)?
- [ ] Were **events, invariants, and mappings** explained or included?
- [ ] Were **ServiceProviders / Registrations** (if needed) updated in config?
- [ ] Are all rules above satisfied?
