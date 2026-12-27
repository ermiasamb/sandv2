# M5 — Quality, evidence and billing

## Implemented

- Checklist templates have family/version, scoped applicability and versioned items. Templates are locked when attached to operational work; item editing is blocked after use. Checklist answers reference the exact work-order asset and template version. Required items must be answered before verification; duplicate answers preserve the exact version and assigned/actor permission checks apply.
- Staff supervisor verification queue, check-in/out visits and private photo/signature/document attachments. Attachment storage records disk/path, MIME, size and checksum. Staff downloads require a scoped authenticated browser session or bearer token. Clients do not receive staff notes, private evidence or technician details.
- `BillingService` snapshots price, tax and currency at charge creation. Prices use DECIMAL fields (never floats), and finance access is permission-controlled. Verification creates charges; invoices are read-only records with a charge relation and explicit finance actions where permitted. Voiding an invoice updates linked charge statuses while preserving history.
- SLA rules, reason codes and price-rule configuration are staff-only and organization-scoped. Existing checklist versions and prices are never rewritten for completed operational history.

## Validation

- `MilestoneWorkflowTest`: checklist blocks verification, checklist immutability after first use, answer and price snapshot, finance charge/invoice behavior, and private evidence download checks.
- `OperationalSafetyTest`: archive excludes pending/unprocessed evidence and unsettled charges; client archive fields are recursively filtered.
- Browser smoke visits checklist templates, reason codes, SLA rules, price rules, charges, invoices, verification queue and visits.

## Open business decisions

Confirm client-specific cleaning price basis (per visit, work order or asset), actual tax and invoice rules and any external accounting mapping. Demo pricing is explicitly fictional (ETB 100 per asset, 15% tax); do not use it in production.
