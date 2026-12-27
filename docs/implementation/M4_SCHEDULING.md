# M4 — Scheduling, precedence and conflicts

## Implemented

- Configurable service plans: interval/unit, next due, generation lead days, matching window and asset/site/client scope. The cleaning interval defaults to 18 days; generation lead is deliberately not silently defaulted by the platform. Plan/client/organization settings are consulted in that order; demo data explicitly configures its plan.
- `SchedulingService` records each preview/generation batch and every candidate, including deterministic generation key, outcome, linked work order, matched manual work order and diagnostics. Unique committed keys and row locking guard repeat/concurrent generation. Preview writes batch diagnostics but does not mutate work orders or advance the plan. Preview/commit counts include eligible, created, linked, blocked-by-manual, duplicate, configuration-required and review-required.
- Equivalent manual demand is checked before scheduler creation. If a manual exists first, scheduler creation is suppressed and links the manual work order in diagnostics; when generated exists first, a later manual preserves and places it on dispatch hold and records a conflict. Manual/manual collisions place both jobs on hold; resource overlap is separately recorded and is never auto-resolved by manual origin.
- `ConflictService` provides explicit resolution with a mandatory reason, event history, audit, optional rescheduling/reassignment, confirmed keep-both and generated cancellation. The conflict workspace compares origin, status, service/site/assets, schedule and diagnostics. Open conflicts prevent dispatch on a held job; ordinary explicit holds can be released without clearing unrelated conflict state.
- Staff scheduling, dispatch board and conflict pages are separate and authorization-checked. Clients have no conflict-management controls or internal dispatch information.

## Validation

- `MilestoneWorkflowTest`: scheduler-before-manual, manual-before-scheduler, manual/manual collision, matching-window/terminal behavior, idempotent repeated generation, non-mutating preview and technician overlap.
- `OperationalSafetyTest`: ordinary hold release versus open-conflict hold.
- Browser smoke checks the schedule preview action, manual warning and conflict workspace; screenshots are captured at 1440/1366/1024/768/390 px.

## Open business decisions

Confirm matching-window days, exact time versus due-date equivalence, and service-type mutually exclusive groups. The system currently supports an explicit matching group plus window and defaults the window to zero if unconfigured. Confirm global scheduler lead and overrides before enabling cron-driven generation in a real organization. Real concurrency under MySQL remains to be exercised on the intended host; row locking and unique keys are implemented and repeat generation is tested on SQLite.
