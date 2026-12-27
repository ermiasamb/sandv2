# Repository assessment — M0

Date: 2026-12-25. Branch: `arena/889f8102-sandv2`. Base: `8a536ecf08cdd90c7c0ee590a1f99d7dae918900` (`Initial commit`).

## Evidence and current state

- `git status --short --branch` reported a clean branch; `git ls-files` returned only `README.md`. The working tree contained `.git/` and `README.md` (`# sandv2`). There was no Laravel application, `composer.json`, lockfile, `package.json`, migrations, schema dump, models, panels, routes, tests, or deployment configuration.
- The supplied `Field_Service_Platform_Proposal_and_System_Design_v4.md` is the authoritative business/system design, together with `AI_Agent_Implementation_Prompt.md`. The screenshot is a visual reference only, not branding or data to copy. No PHPRunner database/dump or actual hosting credentials were supplied; no production data is touched.
- Initial runtime: Debian 12 (bookworm), x86_64; Node 22.22.3 and npm 10.9.8. `php -v`, `composer --version`, `mysql --version` and `command -v docker` found no executables. `sudo -n true` succeeded. GitHub CLI was authenticated. Runtime bootstrap and PHP extension verification are recorded in `docs/implementation/M1_CHECKPOINT.md` after execution.
- Official Laravel 13 `13.x` framework `composer.json` declares `php: ^8.3`; official Laravel skeleton `13.x` declares `laravel/framework: ^13.17`. Official Filament 5 `5.x` panel package declares PHP `^8.2`; its support package declares Laravel `^11.28|^12.0|^13.0`, Livewire `^4.4.9`, and `ext-intl`. Filament’s official repository explicitly distinguishes the stable Livewire panel builder from the experimental React/Inertia implementation. Latest GitHub release tags observed: Laravel `v13.49.0`, Filament `v5.12.7` (metadata, not a claim of local installation).
- Official sources consulted: [Laravel 13 deployment](https://github.com/laravel/docs/blob/13.x/deployment.md), [Laravel 13 queues](https://github.com/laravel/docs/blob/13.x/queues.md), [Laravel 13 scheduling](https://github.com/laravel/docs/blob/13.x/scheduling.md), [Laravel 13 Sanctum](https://github.com/laravel/docs/blob/13.x/sanctum.md), [Filament 5 installation](https://github.com/filamentphp/filament/blob/5.x/docs/01-introduction/02-installation.md), [panel configuration](https://github.com/filamentphp/filament/blob/5.x/docs/05-panel-configuration.md), [custom themes](https://github.com/filamentphp/filament/blob/5.x/docs/08-styling/01-overview.md), [CSS hooks](https://github.com/filamentphp/filament/blob/5.x/docs/08-styling/02-css-hooks.md), [Filament 5 tables](https://github.com/filamentphp/filament/tree/5.x/docs/12-components), and the package manifests above. The package lockfile is the final compatibility evidence.

## Gaps and risks

- No existing application behavior needs preserving. Bootstrap Laravel 13 instead of attempting a migration from an absent legacy checkout. Do not infer client-specific rules from sample data.
- Hosting provider, plan, PHP extensions, MySQL 8 version/capabilities, quotas, cron, SMTP and backups are unknown. Shared-hosting readiness cannot be certified without host access or a supplied checklist. The target must not silently downgrade Laravel or depend on Redis, Supervisor, permanent Node, or WebSockets.
- The source proposal leaves scheduling lead time, matching window, per-asset cleaning charge basis, tax/invoice requirements, Ethiopian calendar, client sign-in, legacy precedence and longer retention to discovery. Document reversible defaults; do not silently implement client-specific assumptions.
- No legacy database dump is available; profiling/import tooling must start as an explicit, non-destructive milestone, not claim to have reconciled records.

## Implementation sequence

1. **M1 — this checkpoint:** Laravel 13, stable Filament 5/Livewire 4, two panel providers, custom themes, role-aware access, organization/client/site identity foundation, audit baseline, API token/profile scaffolding, test and deployment evidence.
2. **M2:** client areas/sites and asset categories/models/movements/QR, scoped CRUD and site assignment, realistic demo data.
3. **M3:** requests, work-order canonical lifecycle, assignments, visits, reasons and history; shared actions and policies.
4. **M4:** plans, batches, deterministic generation, manual precedence, resource/manual collisions and conflict workspace.
5. **M5:** checklist versions, evidence, supervisor verification, price snapshots/charges/invoices.
6. **M6:** expanded client workflows, API endpoints, OpenAPI and scoping tests.
7. **M7:** reports, archive copy/verify, legacy mapping and exception reports, hosting and cutover validation.

## Milestone 1 entity boundaries

Foundation tables: `organizations`, `clients`, `client_areas`, `sites`, `users`, `site_user`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` (Spatie), `audit_events`, Laravel `cache`/`cache_locks`, `jobs`/`job_batches`/`failed_jobs`, `sessions`, `password_reset_tokens`, `notifications`, Sanctum `personal_access_tokens`. `service_types` and `asset_categories`/`asset_models`/`assets` may be introduced as a minimal, read-only operational preview once the M1 baseline passes; the complete M2 CRUD remains separate. The full eventual entity inventory and migration ordering are maintained in `docs/implementation/M1_CHECKPOINT.md`.
