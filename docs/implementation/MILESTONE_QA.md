# M2–M7 browser and visual QA

## Reproduce

Run against a **demo-only** seeded database and an app listening on port 8000. The interaction smoke creates and then cancels two temporary manual work orders and dismisses their conflict to verify the real UI; operational history is preserved, and the original seeded conflict remains available.

```bash
php artisan migrate --seed
npm ci
npm run build
php artisan serve --host=0.0.0.0 --port=8000
# In another terminal:
npm run qa:milestones
# Optional: Chromium in a nonstandard sandbox location
CHROMIUM_PATH=/tmp/chromium LD_LIBRARY_PATH=/tmp/fsmp-browser/libs/lib npm run qa:milestones
# Fast interaction-only run (does not overwrite the complete screenshot report):
FSMP_INTERACTIONS_ONLY=1 FSMP_SCREENSHOT_DIR=/tmp/fsmp-interactions npm run qa:milestones
```

The browser independently logs into `/admin` and `/portal`, checks HTTP status and visible error text, captures browser page errors and tests horizontal overflow at 1440, 1366, 1024, 768 and 390 px. The complete machine-readable report is [smoke.json](../screenshots/milestones/smoke.json). The script tests 59 routes including detail and create/edit routes, and captures screenshots of key work screens at all five widths, plus schedule and conflict modal screenshots. The earlier M1 screenshot set remains separate in [docs/screenshots](../screenshots/metrics.json).

## Interactions

- Manual work-order preview warns when equivalent demand exists and updates when service/assets/due change.
- Schedule preview opens its Filament modal and submits a non-mutating preview batch visible in the history table.
- Conflict workspace shows side-by-side comparison and exact diagnostics; the resolution modal can be opened and canceled without changing the seeded conflict.
- A temporary duplicate conflict is created through the API, resolved through the browser UI, and its two demo work orders are then canceled with a reason; no records are hard-deleted.
- Asset search and pagination operate against 27 seeded assets; the 25/50/100 page-size setting is available.

## Representative screenshots

- [Admin dashboard, 1440](../screenshots/milestones/admin-dashboard-1440.png)
- [Admin work-order create, 1440](../screenshots/milestones/admin-work-orders-create-1440.png)
- [Admin conflict detail, 1440](../screenshots/milestones/admin-conflicts-detail-1440.png)
- [Admin schedule modal, 1440](../screenshots/milestones/admin-scheduler-modal-1440.png)
- [Admin conflict resolution modal, 1440](../screenshots/milestones/admin-conflict-resolution-1440.png)
- [Admin work-order detail, 390](../screenshots/milestones/admin-work-orders-detail-390.png)
- [Portal work-order tracking, 1440](../screenshots/milestones/portal-work-orders-1440.png)
- [Portal service request form, 390](../screenshots/milestones/portal-service-requests-create-390.png)

## Scope and limitations

Screenshots are generated against fictional seeded data only. The browser test checks width and page errors; it does not replace manual assistive-technology, production-host or MySQL load testing. No production deployment, SMTP, legacy import or archive restore sign-off is claimed.
