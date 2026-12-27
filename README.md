# Field Service Management Platform

Laravel 13 modular monolith for field service operations, with stable Filament 5 / Livewire 4 staff and client panels, a versioned Sanctum API, and shared-hosting deployment constraints. The Flutter technician application, stock/inventory, fleet/vehicles and surveys are explicitly out of scope.

## Local setup

Requires PHP 8.3+, Composer 2.2+, Node 20.19+/22.12+, and SQLite for local development/tests (MySQL 8.x for production).

```bash
composer install
cp .env.example .env
php artisan key:generate
mkdir -p database storage/framework/{cache/data,sessions,views} storage/logs
touch database/database.sqlite
php artisan migrate --seed
npm ci
npm run build
php artisan filament:assets
php artisan serve --host=0.0.0.0 --port=8000
```

- Staff: `http://localhost:8000/admin` — `admin@example.test` / `password` (demo only).
- Client: `http://localhost:8000/portal` — `manager@example.test` / `password` (demo only).
- Outlet user: `outlet@example.test` / `password` (demo only; assigned to Bole Outlet).
- In an Arena/E2B preview, the app detects the sandbox hostname and keeps assets, Livewire updates and login redirects on the browser’s origin even when the proxy rewrites the host. Outside E2B, set `APP_PREVIEW_URL` only if a reverse proxy hides the public origin; leave it empty for normal local or production hosting.

## Validation

```bash
php artisan test
php artisan route:list
npm run build
composer validate --strict
npm audit
npm run qa:screenshots # M1; running seeded app; set CHROMIUM_PATH if needed
npm run qa:milestones # M2–M7; running seeded demo app; set CHROMIUM_PATH if needed
npm run qa:preview-login # checks real CSS/JS and login through a simulated preview proxy
```

## Documentation

- [Repository assessment](docs/implementation/REPOSITORY_ASSESSMENT.md)
- [Decision log](docs/decisions/DECISION_LOG.md)
- [M1 checkpoint](docs/implementation/M1_CHECKPOINT.md)
- [M2 — clients and assets](docs/implementation/M2_CLIENTS_ASSETS.md)
- [M3 — service operations](docs/implementation/M3_SERVICE_OPERATIONS.md)
- [M4 — scheduling and conflicts](docs/implementation/M4_SCHEDULING.md)
- [M5 — quality and billing](docs/implementation/M5_QUALITY_BILLING.md)
- [M6 — portal and API](docs/implementation/M6_PORTAL_API.md)
- [M7 — reports, archive and migration](docs/implementation/M7_REPORTS_ARCHIVE_MIGRATION.md)
- [Milestone browser and visual QA](docs/implementation/MILESTONE_QA.md)
- [Shared-hosting runbook](docs/deployment/SHARED_HOSTING.md)
- [API contract](docs/api/openapi.yaml)

The authoritative proposal and implementation prompt were supplied as attachments; the proposal is not committed as application source. No legacy database dump or hosting credentials were supplied.
