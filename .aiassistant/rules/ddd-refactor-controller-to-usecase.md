---
apply: always
---

# Rule: Refactor Controller → Application Use Case (DDD)

When asked to add business logic to a controller/handler:

- Move rules into an Application Use Case.
- Keep controller as mapper (RequestDTO ⇄ Command, Result ⇄ ResponseDTO).
- If domain state changes, call Aggregate methods and emit Domain Events.
- Persist via Repository (interface from Domain).
  Output must include: new Use Case class, updated controller calling it, DTOs, and where each file lives in the layers.
