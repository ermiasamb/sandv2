# M2 — Clients, outlets and assets

## Implemented

- Organization-scoped `clients`, hierarchical `client_areas`, `sites` and `site_user` responsibilities. Staff and client users are explicitly distinguished; outlet users can only access assigned sites. The admin provides client, site and area CRUD, client/site detail, areas and outlets as client relation managers, and user/site assignment management.
- Configurable asset categories and attribute schema, category-linked asset models, and a canonical asset register. Internal asset numbers and QR identifiers are unique; serial numbers are not globally unique and duplicate serials are flagged for review. Client ownership, site assignment, status, warranty/installation dates, criticality and AMC state are retained.
- Asset creation and editing use `AssetService`; generated QR identities are supported and a QR SVG can be viewed/printed from asset detail. An asset’s outlet cannot be edited directly: staff use the audited movement action, which records from/to site, actor, work order when relevant, reason and time. Repeated movement to the current site is rejected. Asset movement history is visible in admin and read-only to clients through the authorized asset detail where appropriate.
- Staff user directory, technician directory and client-user directory are distinct. Client-user records are site-scoped and cannot be used to grant staff access. `UserPolicy` and panel access are separate checks; hiding a navigation item is not authorization.

## Validation

- `tests/Feature/MilestoneWorkflowTest.php`: asset creation, QR, movement, duplicate move and scoped timeline.
- `tests/Feature/ScopePolicyTest.php`: own-client and assigned-site isolation; cross-client and cross-organization behavior.
- `tests/Feature/ApiAccessTest.php`: scoped asset, client and site reads.
- Browser smoke covers admin client/site/area/asset lists, detail/create/edit routes and portal asset/site details. The milestone screenshot script also checks asset search and pagination.

## Risks / material decisions

No live customer data is seeded. Category JSON schema is configurable but does not yet provide a dynamic per-category asset form builder; existing attribute JSON is persisted and can be configured through the model/API integration as needed. Asset serial collisions are review flags, not a hard constraint. No production migration or import is claimed.
