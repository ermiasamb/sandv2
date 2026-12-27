# Shared-hosting deployment runbook

Target: Laravel 13, PHP 8.3+, MySQL 8.x/InnoDB/utf8mb4, stable Filament 5 and Livewire 4. The actual hosting provider/plan has not been supplied; this is a checklist, not a certification.

## Host readiness (must be verified on the target)

- [ ] PHP 8.3+ CLI and web SAPI; verify `php -v` in both contexts.
- [ ] Extensions: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `session`, `tokenizer`, `xml`; additionally `intl` and `zip` for Filament, `pdo_mysql` for production, `iconv` for dependencies, and `sqlite3`/`pdo_sqlite` only for local tests.
- [ ] MySQL 8.x with InnoDB, utf8mb4, foreign keys, transactions and adequate storage quota. Confirm version and backup/restore capability; SQLite is not a production substitute.
- [ ] HTTPS and document root pointed only to `public/`; no source, `.env`, backups or evidence under the document root.
- [ ] Writable `storage/` and `bootstrap/cache/`; private evidence and archive disks outside public root, with adequate quota and backup/restore policies.
- [ ] Cron at least once per minute; CLI execution time, process overlap and memory limits verified.
- [ ] SMTP credentials, upload limits, disk quota, CPU/I/O limits, and backup/restore procedure confirmed.
- [ ] SSH strongly preferred; otherwise build dependencies/assets in CI and upload a production artifact. No permanent Node, Redis, Supervisor, WebSockets or Octane required.

## Build and deploy

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan filament:assets
cp .env.example .env # first deploy only; never overwrite a production .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=RoleSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Set `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database` and SMTP values in the private `.env`. Do not run `DatabaseSeeder` or `OperationalSeeder` in production; `RoleSeeder` is the safe non-demo role/permission bootstrap and preserves existing role permissions when rerun. Create an admin through a controlled provisioning process and assign the `admin` role explicitly.

## Cron and queue

One cron entry per minute (adjust paths for the host):

```cron
* * * * * cd /home/account/app && /usr/bin/php artisan schedule:run >> /home/account/logs/fsmp-cron.log 2>&1
```

The scheduler invokes bounded database queue work once per minute:

```bash
php artisan queue:work database --stop-when-empty --max-time=50 --timeout=40 --tries=3
```

Validate against actual host execution limits; `withoutOverlapping` is enabled. If the host forbids process spawning or has a shorter execution limit, reduce `--max-time`/`--timeout` or split work into smaller jobs. Do not use a permanent daemon. Monitor failed jobs, cron last-run health (`operations:heartbeat` is scheduled first each minute), storage and DB quota. The admin dashboard reports Healthy, Stale or Not observed; an unobserved heartbeat is not a deployment certification.

## Backups and rollback

- Back up the database and private evidence before every migration. Verify restore into an isolated environment.
- Keep at least four rolling years online. Archive is copy-and-verify only; no live pruning until restore tests and explicit sign-off.
- Keep the previous application artifact and lockfiles. Rollback code separately from schema; do not blindly roll back destructive data migrations.
- If the host cannot satisfy PHP 8.3+ or Laravel-required extensions, report the blocker; do not downgrade Laravel or weaken security.
