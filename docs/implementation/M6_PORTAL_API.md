# M6 — Client portal and REST API

## Implemented

- Independent `/portal` Filament provider with client dashboard, authorized site/outlet list and detail, asset register/detail, service request history/create/detail, work-order list/detail and progress history, reports, permitted invoices and a full profile. Staff-only setup, conflicts, assignments, internal notes and costs are not exposed.
- `/api/v1`: Sanctum token issue/revoke; `/me`; client/area/site/asset/service-type reads; service requests list/create/detail; work-order list/create/detail/status; visit list/create/check-in/check-out/evidence; invoice list/detail; schedule batch list/preview/generate/detail; conflict list/detail/resolve; checklist answers; scoped private evidence download; archive read endpoints. Stable UUIDs are preferred; compatibility numeric aliases are resolved/checked against scope where supported.
- API controllers use Laravel Resources, Form Requests and the same domain actions as Filament. Tokens are scoped by read/write abilities, and role/organization/client/site authorization is still mandatory. Clients cannot create work orders or resolve conflicts. Unauthenticated API requests return JSON even without an `Accept` header.
- `Idempotency` middleware canonicalizes arrays, hashes multipart upload contents, locks per organization/user/key, and stores successful JSON receipts with the operation in a transaction. Changed payloads return 409; unauthorized/invalid requests are not recorded as successful.
- [OpenAPI 3.0.3](../api/openapi.yaml) documents bearer auth, pagination, UUID aliases, idempotency, private evidence and errors.

## Validation

- `ApiAccessTest`: issue/revoke, inactive users, cross-client/site and asset scoping.
- `OperationalSafetyTest`: canonical idempotency replay, changed payload rejection and per-user isolation.
- `PanelAccessTest`: all roles, panel differences, mixed-role and inactive-user denials.
- Browser smoke authenticates admin and client independently; the portal is also smoke-tested at responsive widths. The full route list can be reproduced with `php artisan route:list --path=api`.

## Risks

API reports are not exposed as separate endpoints in this milestone; staff/client reports are available in their panels. The API is an integration boundary and does not implement Flutter, mobile offline synchronization or third-party integrations. Configure SMTP, token policy and hosting limits before production.
