# M3 — Requests, work orders and visits

## Implemented

- `service_requests`: staff and authorized client creation, scoped list/detail, priority, site/asset context and explicit conversion to a canonical work order. Conversion marks the request converted without deletion; duplicate conversion is rejected. Service-type UUIDs are available from the API and service-request detail includes a conversion action for staff.
- `work_orders`: one canonical model for manual, scheduler, integration and legacy-origin work. Origin, channel and urgency are independent; manual is not implicitly an emergency. Work-order assets are a relation, allowing one job to cover multiple assets. Status history records actor, source, timestamp and reason; work orders cannot be hard-deleted.
- Work-order detail includes assets, assignments, visits, history, reasons, checklists, attachments and charges as authorized. Manual work-order create provides a server-side equivalent-demand warning; save rechecks the rule in a transaction. Existing equivalent manual jobs are preserved; generated jobs are held when a manual equivalent appears later.
- `WorkOrderService` provides validation, status transitions, assignments, reason recording and scope checks. The `on_hold` and `cancelled` transitions require a reason. Technicians must be actively assigned for technician-specific operations. Technician selection requires an active same-organization staff technician.
- Visits support creation, assigned technicians, check-in/out, location, outcome, signer name and private notes. Staff-only evidence uploads validate file type/size, store to the private disk and use authorization-checked download routes. The API uses Sanctum `write` ability in addition to role and record scope.

## Validation

- `MilestoneWorkflowTest`: service-request conversion, state history and invalid transitions, visits/private evidence, work-order duplicate precedence and technician overlap.
- `OperationalSafetyTest`: hold release, conflict state, API idempotency and nested client data exclusion from archive.
- Browser smoke includes staff and portal service-request/work-order lists and details, and the manual warning, assignment and visit entry points.

## Risks

No Flutter/offline technician app is included. Mobile delivery can use the same REST endpoints; attachment checks and technical field selection are not client-facing. A deployed SMTP provider and shared-host queue limits remain unverified.
