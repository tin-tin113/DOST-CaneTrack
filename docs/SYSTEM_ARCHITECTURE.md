# CaneTrack — System Architecture Explanation

## Architectural Pattern
CaneTrack follows Laravel's standard **Model-View-Controller (MVC)** architecture enhanced with dedicated **Service Classes**, **Form Request Validators**, **Authorization Policies**, and **Route Middleware**:

1. **Routing & Middleware Layer (`routes/web.php`, `app/Http/Middleware/`)**
   - Public routes are restricted to Login and Password Reset (no public self-registration).
   - All application routes are protected by `auth` and `active` (`EnsureUserIsActive`) middleware.
   - User Management routes additionally enforce `admin` (`EnsureUserIsAdmin`) middleware.

2. **Validation Layer (`app/Http/Requests/`)**
   - Every create/update endpoint validates inputs server-side via dedicated `FormRequest` classes.
   - Prevents negative quantities/costs, invalid date orders (`expected_harvest_date >= planting_date`), mismatched plot-cycle pairs, and unauthorized cross-farm submissions.

3. **Authorization Layer (`app/Policies/` & Eloquent Scopes)**
   - Nine dedicated Laravel Policies (`UserPolicy`, `FarmerPolicy`, `FarmPolicy`, `FarmPlotPolicy`, `CroppingCyclePolicy`, `CultivationActivityPolicy`, `AgriculturalInputPolicy`, `ProductionExpensePolicy`, `HarvestRecordPolicy`) enforce server-side RBAC and farm ownership.
   - Every domain model exposes a `scopeAccessibleBy(Builder $query, User $user)` scope ensuring Farm Recordkeepers only query records linked to their assigned farms in `farm_user`.

4. **Business Logic & Aggregation Layer (`app/Services/`)**
   - `ProductionMetricsService`: Single authoritative source for dashboard KPIs, Chart.js datasets, non-duplicated expense aggregation, and harvest totals (per plot, per cycle, authorized total, and historical annual totals).
   - `CsvExportService`: Streams RFC-4180 UTF-8 CSV files with spreadsheet formula-injection sanitization.

5. **Presentation Layer (`resources/views/`, `resources/css/`, `resources/js/`)**
   - Server-rendered Laravel Blade templates styled with **Bootstrap 5** and **Bootstrap Icons** bundled via Vite.
   - Interactive **Chart.js** dashboard visualizations with clean empty states.
   - Progressive vanilla JavaScript enhancements for cascading plot-to-cycle dropdowns, reusable Bootstrap delete confirmation modals, and live preview calculations (with the server always authoritative).
   - Dedicated print-friendly report layout (`@media print`).

## Security Controls
- **CSRF Protection:** `@csrf` tokens on all state-changing forms.
- **Password Hashing:** Bcrypt (`Hash::make` / `hashed` model cast).
- **Brute-Force Protection:** Rate limiting on login attempts (`RateLimiter`).
- **SQL Injection Prevention:** Parameterized Eloquent ORM queries throughout.
- **XSS Protection:** Automatic Blade `{{ }}` escaping across all views.
- **CSV Injection Mitigation:** Neutralizes leading `=`, `+`, `-`, `@` characters in CSV exports.
- **Session Hygiene:** Session regeneration on login and invalidation + token regeneration on logout or deactivation.

