# M1 checkpoint — foundation

Date: 2026-12-25 UTC. Branch: `arena/889f8102-sandv2`, from `8a536ecf08cdd90c7c0ee590a1f99d7dae918900` (`main`). The authoritative companion is `Field_Service_Platform_Proposal_and_System_Design_v4.md` (v4.0); `AI_Agent_Implementation_Prompt.md` supplies delivery instructions. The supplied screenshot is a visual reference, not branding or data to reproduce. The original checkout contained only `README.md`; no application or production data was overwritten. See [repository assessment](REPOSITORY_ASSESSMENT.md) and [decision log](../decisions/DECISION_LOG.md).

## 1. Runtime and package evidence

| Check | Actual result |
| --- | --- |
| `php -v`; `php artisan about --only=environment` | PHP **8.4.22** CLI, Laravel **13.49.0**, Composer **2.11.3**; project platform target is PHP **8.3.0** in `composer.json`. PHP 8.3 itself was not installed/tested. |
| `composer show --locked` | `filament/filament` **5.12.7**, `livewire/livewire` **4.4.13**, `laravel/sanctum` **4.5.0**, `spatie/laravel-permission` **6.25.0**, `phpunit/phpunit` **12.5.51**. Stable Livewire panel builder; no React/Inertia implementation. |
| `npm ls --depth=0` | Tailwind CSS and `@tailwindcss/vite` **4.3.5**, Vite **7.3.8**, Laravel Vite plugin **2.0.1**, Playwright **1.58.2**; esbuild overridden to **0.28.2**. Node **22.22.3**, npm **10.9.8**. |
| `composer validate --strict` | `./composer.json is valid`; 143 locked packages, zero advisories reported on resolution. |
| `npm audit`; `npm audit --omit=dev` | Zero vulnerabilities (both commands were run). |
| `php -m` | `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `iconv`, `intl`, `json`, `mbstring`, `openssl`, `pcntl`, `pcre`, `PDO`, `pdo_mysql`, `pdo_sqlite`, `session`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, `zip`, `zlib`, `sodium` and `mysqlnd` confirmed. `pdo_mysql` is available; an actual MySQL 8 server was not supplied or tested. |
| `npm run build` | Passed: two project-owned Filament themes plus app CSS; Vite generated ~703 KB CSS per theme (~72 KB gzip). `php artisan filament:assets` published Filament’s scripts/fonts. |

PHP/Composer and Chromium were absent in the base sandbox. A native PHP 8.4 runtime and browser were installed under `/tmp` and wrappers are available as `php`/`composer`; these are sandbox tools, not production dependencies. Packagist TLS was unavailable from the sandbox; a temporary GitHub-backed metadata mirror was used to resolve the lockfile. The resulting `composer.lock` records the standard Packagist package names and GitHub distribution URLs. No production host, MySQL server, SMTP credentials, legacy dump or hosting quotas were provided. The [shared-hosting runbook](../deployment/SHARED_HOSTING.md) documents blockers and checks rather than claiming a deployment.

## 2. Implemented migrations and ordering

`php artisan migrate --force`, `php artisan db:seed --force` and `php artisan migrate:status` succeeded on local SQLite. The test suite uses a fresh in-memory SQLite database through `RefreshDatabase`. MySQL 8/InnoDB/utf8mb4 is configured for production and still needs host verification. The following migrations ran in batch 1, in this dependency order:

| Order | Migration | Entities / purpose |
| --- | --- | --- |
| 1 | `0001_01_01_000000_create_laravel_platform_tables.php` | `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`, `notifications`. Laravel database queue/cache/session infrastructure. |
| 2 | `0001_01_01_000001_create_identity_and_geography_tables.php` | `organizations` → `clients` → `client_areas` → `sites` → `users` → `site_user`. Organization/client/site FKs; UUIDs; scope indexes; parent hierarchy; site responsibilities. |
| 3 | `0001_01_01_000002_create_roles_permissions_tables.php` | `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`; guard and role/permission indexes. |
| 4 | `0001_01_01_000003_create_sanctum_and_audit_tables.php` | `personal_access_tokens`, `audit_events`; token hash/expiry indexes; organization/actor audit FKs, UUID, correlation ID, before/after snapshots and reason. |
| 5 | `0001_01_01_000004_create_asset_preview_tables.php` | `asset_categories` → `asset_models` → `assets`; organization/client/site/category/model FKs; globally unique internal asset number and QR; serial is indexed but **not unique**; duplicate review flag; optional site; soft deletion for assets. |

The five application migrations plus Laravel’s migrations bookkeeping are the implemented entity baseline. `asset_movements` is intentionally not claimed as implemented. Future entity/migration groups, in dependency order: M2 `asset_movements` and client/asset CRUD; M3 `service_types`, `service_requests`, `reason_codes`, `work_orders`, `work_order_assets`, `work_order_reasons`, `work_order_assignments`, `visits`, `visit_technician`, `status_histories`, `attachments`; M4 `service_plans`, `schedule_batches`, `schedule_batch_items`, `work_order_conflicts`, `work_order_conflict_events`; M5 `checklist_templates`, `checklist_items`, `checklist_answers`, `sla_rules`, `price_rules`, `charges`, `invoices`; M7 `archive_batches`, `work_order_archive_index` and import reconciliation tables; `sync_receipts` only if API idempotency requires it. There is no legacy operational `job`/`job_scheduler` table and no stock, fleet, surveys or Flutter module.

## 3. Panel access and authorization

| Identity / role | `/admin` | `/portal` | Scope / notes |
| --- | --- | --- | --- |
| Guest | 302 → `/admin/login` | 302 → `/portal/login` | Verified. |
| `admin`, `dispatcher`, `supervisor`, `technician`, `finance` | 200 | 403 | Staff must be active, have an organization and have no client ID. Resource/action permissions still apply. |
| `client_manager` | 403 | 200 | Active; own client only. Client managers are not staff. |
| `outlet_user` | 403 | 200 | Active; own client and assigned sites only. No cross-site asset/site reads. |
| Inactive or no role | 403 in panels; token issue 422 | 403 in panels; token issue 422 | No organization/role scope is also denied. |
| Mixed staff/client roles | 403 | 403 | Fail closed to prevent a malformed role assignment from widening visibility. |

`App\Models\User` implements Filament panel access; `AccessScope`, `ClientPolicy`, `SitePolicy`, `AssetPolicy` and `UserPolicy` enforce record scope independently of navigation. Staff-only `/admin/clients` returns 403 to a client; `/portal/clients` is not a route and returns 404. API token issue returns a revocable `read` token; revocation deletes the current personal token. API unauthenticated requests return JSON 401 with and without an `Accept` header. The API uses scoped Laravel Resources and UUID routes. The evidence route is authorization-protected and returns 404 until scoped visit/attachment entities exist; no private evidence is exposed.

## 4. Custom themes and browser evidence

Both independent panel providers own a Vite theme (`resources/css/filament/admin/theme.css` and `resources/css/filament/portal/theme.css`) and share explicit `fi-*` hooks/tokens in `resources/css/filament/shared.css`. The rendered theme uses navy navigation, neutral workspace, 2–4 px geometry, restrained blue accent, visible row separators, compact 42 px ordinary desktop data rows, local Inter, local initials avatars and a mobile stacked-label fallback. No external avatar/font calls are needed. The browser checked 22 screens: login for each panel at 1440 px; dashboard and asset list for both panels at 1440, 1366, 1024, 768 and 390 px. It recorded zero failed HTTP responses and zero JavaScript page errors; document width matched viewport at all tested widths. The 390 px asset lists use label/value stacking rather than clipped columns. Screenshots were visually inspected; [machine-readable metrics](../screenshots/metrics.json) are included.

| Screen | Screenshot |
| --- | --- |
| Admin dashboard, 1440 | [admin-dashboard-1440.png](../screenshots/admin-dashboard-1440.png) |
| Admin asset table, 1440 | [admin-assets-1440.png](../screenshots/admin-assets-1440.png) |
| Client portal asset table, 1440 | [portal-assets-1440.png](../screenshots/portal-assets-1440.png) |
| Admin mobile asset list, 390 | [admin-assets-390.png](../screenshots/admin-assets-390.png) |
| Client portal dashboard, 390 | [portal-dashboard-390.png](../screenshots/portal-dashboard-390.png) |
| Both login screens | [Admin](../screenshots/admin-login-1440.png) · [Portal](../screenshots/portal-login-1440.png) |

![Admin asset table — 42 px desktop rows](../screenshots/admin-assets-1440.png)

![Client portal mobile asset list — stacked label/value rows](../screenshots/portal-assets-390.png)

## 5. Tests and live smoke checks

- `php artisan test`: **25 passed, 80 assertions**, 1.48 s on the final run. `RolesTest` (1); `ApiAccessTest` (5); `AuditTest` (1); `PanelAccessTest` (15 including a data set for each role); `ScopePolicyTest` (3). These cover guest redirects, all staff/client roles, inactive/mixed/no-role/missing-organization users, cross-client/site/organization access, API token issue/read/revoke and audit actor/before/after/reason/correlation.
- `npm run qa:screenshots`: passed; Chromium **158.0.8127.0**, Playwright 1.58.2. It authenticates separately in each panel and reuses the two sessions across widths to respect Filament’s login rate limiter. The screenshot output and metrics are in `docs/screenshots/`.
- Live HTTP smoke: `/admin/login` 200, `/portal/login` 200; `/api/v1/me` unauthenticated 401 JSON with/without `Accept`; token issue 201, authenticated `/me` 200, revoke 200, reused token 401. The local server is `0.0.0.0:8000` (preview process `field-service-platform-06f1f4b6`).
- `php artisan route:list --json`, `composer validate --strict`, `npm audit`, `npm run build` and `php artisan migrate:status` were also executed. The OpenAPI YAML parsed successfully (7 paths, 6 schemas). `php artisan schedule:list` listed the bounded database worker every minute; invoking `php artisan queue:work database --stop-when-empty --max-time=50 --timeout=40 --tries=3` exited normally with `Worker STOPPED Queue empty`. No MySQL runtime, production deployment or legacy import was claimed.

## 6. Remaining risks and next milestone

- Hosting provider/plan, CLI and web PHP versions, MySQL 8 capabilities/quotas, SMTP, cron execution limits and backup/restore are unknown. Do not certify production readiness; use the hosting checklist. SQLite is local/test only.
- M1 is a foundation, not the full product: assets are a read-only preview; client/site/asset CRUD and asset movements are next in M2. Work orders, scheduling/conflicts, checklist versions, billing, reports, archive and legacy reconciliation are not implemented yet.
- Business defaults remain open: scheduler lead days and overrides, matching window and mutually exclusive service groups, manual creation/conflict roles, cleaning billing basis, tax/invoices, Ethiopian calendar, sign-in method, legacy classification and extended retention. The 18-day cleaning interval is the proposal default; do not hard-code generation lead days. Four rolling years must remain online; archive starts copy-and-verify only, with no pruning until restore tests and explicit sign-off.
- No legacy dump was provided. Known proposal findings to preserve in import reports: ~341,315 scheduler rows, ~240,204 jobs, ~64,000 repeated combinations, ~2,200 jobs without outlets, ~3,353 machines sharing serials, and 13,206 outlets with only 1,649 coordinates.

To reproduce: `php artisan test`, `npm run build`, `php artisan filament:assets`, `php artisan migrate:status`, `composer validate --strict`, `npm audit`, then `npm run qa:screenshots` against a running seeded app (set `CHROMIUM_PATH` if Chromium is not in Playwright’s default location). The [README](../../README.md) has setup and demo credentials; demo data must never be seeded in production.
