# Feature-based structure

The project is organized by business capability. A feature owns its API surface and its UI modules; shared infrastructure stays in shared folders.

## Laravel API

Feature code lives under `backend/app/Features/<Feature>/`:

```text
Features/<Feature>/
├── Http/
│   ├── Controllers/Api/V1/
│   ├── Requests/
│   └── Resources/
├── Services/
└── supporting code (Jobs, Exports, Policies, Notifications, ...)
```

Examples include `Auth`, `Attendance`, `Billing`, `Company`, `Employee`, `Payroll`, and `Leave`. Shared HTTP base classes, middleware, models, enums, and response helpers remain under `backend/app/` because they are used by multiple features.

Routes import controllers from their feature namespace, for example:

```php
use App\Features\Attendance\Http\Controllers\Api\V1\AttendanceController;
```

## Vue UI

Feature UI modules live under `frontend/src/features/<feature>/`:

```text
features/<feature>/
├── components/
├── composables/
├── types/
└── validation/
```

Cross-feature UI utilities are under `frontend/src/shared/`. The existing `composables/index.ts`, `types/index.ts`, and `validation/index.ts` remain as compatibility barrels and re-export from the feature folders.

Route-level pages remain under `frontend/src/views/`, while lazy-loaded feature screens are imported from `frontend/src/features/*/components` in the router.

## Adding a feature

1. Create the backend feature namespace under `backend/app/Features/<Feature>` and keep controllers, requests, resources, and services together.
2. Create the matching frontend folder under `frontend/src/features/<feature>`.
3. Put reusable cross-feature code in `frontend/src/shared` or the shared Laravel application folders.
4. Add route imports and barrel exports only when a public/shared import is needed.
