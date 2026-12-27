# M7 — Reporting, monitoring, archive and migration

## Implemented

- Staff operational dashboard monitors due/overdue/unassigned work, conflicts, verification, failed jobs and cron heartbeat health. Reports and exports are staff-only, with separate permission checks for billing reports. Portal reports are scoped and do not expose internal notes or costs. CSV is formula-escaped; reports over 500 rows are queued; completed files are privately stored and downloaded through authorization checks.
- `ArchiveService` selects only terminal/closed and financially settled work older than 48 rolling months, excluding open conflicts, active visits, pending verification and unprocessed evidence. The service copies the dependency graph into read-only archive tables, streams evidence into a separate private archive disk, records row and file checksums in the manifest, verifies copied evidence, and builds a searchable index. Staff can download verified archived evidence through scoped browser/API routes. It never prunes live rows. Batches are bounded and resumable; failures are logged and surfaced through status.
- Staff history search provides live and archive search; the API archive index/detail filters private data recursively for clients. Archive records are immutable at the model and endpoint levels; archive creation is admin/settings permission-controlled.
- `LegacyImportService` provides CSV/JSON profiling and organization-scoped idempotent staging with dry-run default, checksum deduplication, exception summaries and canonical-mapping blockers. It flags missing IDs/outlets, duplicate serials and IDs, repeated scheduler combinations, `job`/`job_scheduler` overlap, coordinate gaps and unclear origin. No data is silently dropped or converted without an agreed mapping.
- Database queue and cron are configured. A one-minute scheduler and bounded queue worker are documented; archive is monthly copy-only. Audit and notifications record high-impact operations. No Redis, permanent Node, Supervisor, WebSockets or Octane is required.

## Validation

- `OperationalSafetyTest`: large versus small report behavior, CSV escaping, archive 48-month eligibility, checksum verification, no live deletion, archive client field filtering, legacy dry-run and idempotent staging.
- [Shared-hosting runbook](../deployment/SHARED_HOSTING.md) includes PHP/MySQL verification, public document-root isolation, static build deployment, queue/cron, SMTP, backups and a cutover checklist.

## Blockers / explicit limitations

No legacy dump, canonical mapping, production MySQL, shared-host credentials or SMTP credentials were supplied. The importer does not create canonical operational work without a reviewed mapping. Archive restore and live purge require separate verification and explicit sign-off; purge is disabled in code. Real deployment, backup restoration and large-volume/MySQL performance remain unverified and must not be claimed.
