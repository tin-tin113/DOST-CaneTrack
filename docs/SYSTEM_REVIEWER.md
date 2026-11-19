# CaneTrack — System & Process Reviewer (BSIS Defense Guide)

**System Name:** CaneTrack: Sugarcane Production and Harvest Monitoring System for Small-Scale Farmers  
**Target Locale:** Barangay Matab-ang, Talisay City, Negros Occidental (Hacienda Mana-ul, Hacienda Gusa, and Hacienda Bongyod)  
**Technology Stack:** PHP 8.3, Laravel 13 (MVC), MySQL 8.4, Laravel Blade, Bootstrap 5, Chart.js 4, PHPUnit 12

---

## 1. What CaneTrack Solves

Small-scale sugarcane farmers and farm recordkeepers often rely on paper notebooks or scattered spreadsheets to log field activities, fertilizer purchases, labor expenses, and harvest deliveries. This causes:
- Lost or inconsistent historical cropping records
- Manual calculation errors in input costs and harvest weights
- Double-counting of agricultural input costs inside general expenses
- Difficulty generating filtered summaries per farmer, plot, or cropping cycle

**CaneTrack** centralizes all farm production documentation into a single, normalized MySQL web application with server-side validation, automatic calculations, role-based access control, dynamic charts, and printable/CSV reports.

---

## 2. User Roles & Permissions Matrix

Public self-registration is intentionally disabled. Only an Administrator can create accounts and assign farms.

| Module / Capability | Administrator (`admin`) | Farm Recordkeeper (`recordkeeper`) |
|---|---|---|
| **Login / Logout / Password Reset / Profile** | Yes (if Active) | Yes (if Active) |
| **Dashboard & Charts** | System-wide (all farms) | Scoped strictly to assigned farms |
| **User Management (Create / Edit / Activate / Deactivate / Assign Farms)** | Full CRUD | Blocked (`403 Forbidden`) |
| **Farmers** | Full CRUD (with deletion safeguard) | View-only (farmers owning assigned farms) |
| **Farms & Farm Plots** | Full CRUD (with area & deletion safeguards) | View-only (assigned farms & plots only) |
| **Cropping Cycles** | Full CRUD (with date & deletion safeguards) | View-only (cycles on assigned plots only) |
| **Cultivation Activities** | Full CRUD (all plots) | Full CRUD (assigned farm plots only) |
| **Agricultural Inputs** | Full CRUD (all plots) | Full CRUD (assigned farm plots only) |
| **Production Expenses** | Full CRUD (all plots) | Full CRUD (assigned farm plots only) |
| **Harvest Monitoring** | Full CRUD (all plots) | Full CRUD (assigned farm plots only) |
| **Reports (Browser, Print, CSV Export)** | All farms | Scoped strictly to assigned farms |

> **Deactivated Accounts:** If an Administrator deactivates a user (`is_active = false`), login is blocked immediately. If the user is already logged in, `EnsureUserIsActive` middleware logs them out on their very next request.

---

## 3. End-to-End Business Process Flow

```mermaid
flowchart TD
    A["1. Admin Registers Farmer\n(Brgy. Matab-ang)"] --> B["2. Admin Registers Farm\n(Hacienda Mana-ul / Gusa / Bongyod)\n& Assigns Recordkeeper"]
    B --> C["3. Admin Registers Farm Plots\n(Area <= Farm Total Area)"]
    C --> D["4. Admin Creates Cropping Cycle\n(Planned -> Active -> Harvested -> Closed)"]
    D --> E["5. Log Cultivation Activities\n(Type + 'Other' specify + Autocomplete Person)"]
    D --> F["6. Log Agricultural Inputs\n(Auto Total = Qty x Unit Cost)"]
    D --> G["7. Log Production Expenses\n(Direct Costs + Anti-Double-Counting)"]
    D --> H["8. Log Harvest Records\n(kg / MT -> Auto Normalized to kg)"]
    E --> I["9. Dynamic Dashboard & Chart.js"]
    F --> I
    G --> I
    H --> I
    I --> J["10. Filtered Reports, Print View & CSV Export"]
```

### Step-by-Step Operational Workflow

1. **Farmer Registration (Admin):** Admin registers a farmer with a unique Farmer ID (`FRM-0001`), full name, optional contact number, standardized Brgy. Matab-ang address, registration date, and status.
2. **Farm Registration & Recordkeeper Assignment (Admin):** Admin creates a farm linked to a farmer, selects one of the three official haciendas in Brgy. Matab-ang (**Hacienda Mana-ul**, **Hacienda Gusa**, or **Hacienda Bongyod**), sets total area (ha), and optionally assigns Farm Recordkeepers via the `farm_user` pivot table.
3. **Farm Plot Registration (Admin):** Admin subdivides a farm into plots (`PLT-001`, area in hectares, optional sugarcane variety such as `Phil 2009-1969` or `VMC 84-524`). The system ensures the sum of plot areas cannot exceed the parent farm's total area.
4. **Cropping Cycle Setup (Admin):** Admin creates a cropping cycle (`CYC-2026-001`) tied to a specific plot with planting date, planned harvest date (`>= planting_date`), crop type (Plant Cane / Ratoon), and lifecycle status (`Planned`, `Active`, `Harvested`, `Closed`). Historical cycles remain permanently viewable.
5. **Cultivation Activity Logging (Admin & Assigned Recordkeeper):** Users pick a Farm Plot (which automatically filters Cropping Cycles to that plot), pick an Activity Type (if **Other Cultivation Activity** is selected, a required **"Specify Other Activity"** input appears), pick/type the **Responsible Person** (hybrid autocomplete datalist of farmers, users, and past workers), and save.
6. **Agricultural Input Monitoring (Admin & Assigned Recordkeeper):** Users record fertilizers, planting materials, chemicals, or other inputs with quantity, unit, and unit cost. The server computes `Total Input Cost = Quantity × Unit Cost` using BCMath decimal arithmetic.
7. **Production Expense Monitoring (Admin & Assigned Recordkeeper):** Users log direct operational expenses (labor, land preparation, hauling, supplies, etc.). If a user logs a receipt that corresponds to an existing Agricultural Input, they can link it via the cascading `agricultural_input_id` dropdown—automatically excluding that row from the grand sum so costs are never counted twice.
8. **Harvest Monitoring (Admin & Assigned Recordkeeper):** Users log harvest weights in `kg` or `tons` (Metric Tons). The server blocks harvests on `Planned` cycles or dates earlier than `planting_date`, converts all quantities into canonical `quantity_kg` (`1 MT = 1,000 kg`), and updates plot, cycle, overall, and yearly historical totals automatically.
9. **Dashboard & Chart.js Analytics:** Live MySQL queries populate KPI cards, recent activities, recent harvests, and 3 Chart.js graphs (Harvest by Cropping Cycle, Expenses by Category, Harvest by Farm Plot), all automatically scoped to the logged-in user's authorized farms.
10. **Reports, Print View, & CSV Export:** Users select any of 8 report types, filter by Farmer, Farm Plot, Cropping Cycle, Date Range, and Category, open a clean print-friendly view (`/reports/print`), or download a UTF-8 CSV (`/reports/export/csv`).

---

## 4. Core Business Rules & Automatic Formulas

| Rule / Calculation | Exact Implementation | Where Enforced |
|---|---|---|
| **Agricultural Input Total Cost** | `Total Cost = Quantity × Unit Cost` (BCMath exact decimal, rounded to 2 decimal places) | `AgriculturalInput::calculateTotalCost()` + model `saving` hook + controller |
| **Anti-Double-Counting Expense Total** | `Total Expenses = SUM(Direct Expenses where agricultural_input_id IS NULL) + SUM(Agricultural Inputs total_cost)` | `ProductionMetricsService::getExpenseSummary()` |
| **Harvest Base-Unit Normalization** | `kg × 1 = kg`; `tons (MT) × 1000 = kg`; `MT = kg / 1000` (BCMath exact decimal) | `HarvestRecord::convertToKilograms()` + model `saving` hook |
| **Plot-to-Cycle Ownership** | Submitted `cropping_cycle_id` MUST belong to submitted `farm_plot_id` | All 4 production `FormRequest` classes + JS cascading dropdown |
| **Harvest Timing & Lifecycle** | `harvest_date >= cycle.planting_date` AND `cycle.status !== 'planned'` | `StoreHarvestRecordRequest` |
| **Farm Area Capacity** | `SUM(farm.plots.area_hectares) <= farm.total_area_hectares` (when farm area is set) | `StoreFarmPlotRequest` & `UpdateFarmPlotRequest` |
| **No Negative Values** | `quantity > 0`, `unit_cost >= 0`, `amount > 0`, `area_hectares >= 0.01` | `FormRequest` rules + MySQL `UNSIGNED` columns |
| **Dependent Record Safeguards** | Farmers with farms, farms with plots, plots with cycles/records, and cycles with records cannot be deleted | `hasDependentRecords()` controller check + MySQL `ON DELETE RESTRICT` |
| **Location Scope Enforcement** | Farms restricted to Hacienda Mana-ul, Gusa, or Bongyod in Brgy. Matab-ang, Talisay City | `Farm::LOCATIONS`, `Farmer::ADDRESS_OPTIONS`, `Rule::in(...)` |

---

## 5. Architecture & Security Highlights (For Technical Panel Questions)

- **MVC + Service Layer:** Controllers stay thin and delegate all complex aggregation to `ProductionMetricsService` and CSV streaming to `CsvExportService`.
- **Defense-in-Depth Authorization:**
  1. Route Middleware (`auth`, `active`, `admin`)
  2. Laravel Policies (`app/Policies/*Policy.php`) on every controller action
  3. Eloquent `scopeAccessibleBy(User $user)` on every query so Recordkeepers never even fetch unauthorized rows
  4. `FormRequest` plot-access checks so forged POST requests targeting another farm's `farm_plot_id` are rejected
- **Security Protections:**
  - **CSRF:** `@csrf` token on all POST/PUT/PATCH/DELETE forms
  - **Password Security:** Bcrypt hashing (`Hash::make`), minimum 8 characters, login rate limiting (5 attempts/min per email+IP)
  - **SQL Injection:** Parameterized Eloquent ORM queries only
  - **XSS:** Blade `{{ }}` output escaping throughout
  - **CSV Injection:** `CsvExportService` prefixes leading `=`, `+`, `-`, `@` with `'` so spreadsheets cannot execute formulas

---

## 6. Likely Thesis Defense Questions & Suggested Answers

1. **Q: How do you prevent double-counting when a user enters fertilizer in Agricultural Inputs and also looks at Production Expenses?**  
   **A:** *Agricultural Inputs store itemized input costs (`Quantity × Unit Cost`), while Production Expenses store direct operational costs (labor, hauling, tractor rental). Our `ProductionMetricsService` sums unlinked direct expenses plus Agricultural Input costs. If a user logs a receipt in Production Expenses linked to an existing input via `agricultural_input_id`, the system labels it as linked and excludes it from the grand total—verified by our automated `ExpenseAggregationTest`.*

2. **Q: Why is "Responsible Person" a text input with autocomplete instead of a strict dropdown?**  
   **A:** *In Brgy. Matab-ang smallholder farms, field operations are often carried out by seasonal hired laborers, family members, or contracted harvest crews who do not have CaneTrack login accounts. Using an HTML `<datalist>` populated from registered farmers, users, and previous entries gives dropdown convenience without blocking real-world crew names.*

3. **Q: Why didn't you include GIS mapping, IoT sensors, or AI yield prediction?**  
   **A:** *Those are explicitly outside our MVP scope. Small-scale sugarcane farmers need reliable digital record-keeping, accurate cost tracking, and factual historical harvest monitoring first before introducing hardware or predictive models. Keeping locations text-based (Hacienda Mana-ul, Gusa, Bongyod) and calculations deterministic ensures accuracy and adoption.*

4. **Q: How do you guarantee a Farm Recordkeeper cannot access another farm's data even by changing the URL ID?**  
   **A:** *Authorization is enforced server-side, not just by hiding UI buttons. Every `show`, `edit`, `update`, and `destroy` route checks Laravel Policies (`canAccessFarm` / `canAccessPlot`), every index/dashboard/report query uses `scopeAccessibleBy($user)`, and every create/update form validates plot authorization on the server. Attempting to open an unassigned record URL returns `403 Forbidden`, verified by `FarmAccessRestrictionTest`.*

5. **Q: How did you test the system?**  
   **A:** *We wrote 31 automated PHPUnit unit and feature tests (188 assertions) covering authentication, inactive account blocking, RBAC, farm-level isolation, CRUD with deletion safeguards, BCMath cost/harvest calculations, anti-double-counting, date/area validation, and CSV export—all passing on both SQLite and MySQL 8.4.*

---

## 7. Quick 5-Minute Live Demo Script

1. **Login as Admin:** `admin@canetrack.local` / `P@ssw0rd`
   - Show **Dashboard** KPIs and 3 interactive Chart.js charts.
   - Show **Farmers** & **Farms & Plots** (point out Brgy. Matab-ang — Hacienda Mana-ul, Gusa, Bongyod).
   - Open **Cropping Cycles** and show historical `Closed` vs `Active` cycles.
   - Open **Cultivation Activities -> Record Activity** and show: (a) Plot -> Cycle cascading filter, (b) selecting *Other Cultivation Activity* revealing *Specify Other Activity*, (c) *Responsible Person* autocomplete.
   - Open **Agricultural Inputs** and show live + server-side `Quantity × Unit Cost` calculation.
   - Open **Production Expenses** and highlight the **Combined Total (No Double-Counting)** banner & linked receipt badge.
   - Open **Harvest Monitoring** and show `MT` -> `kg` normalization plus per-plot, per-cycle, and yearly totals.
   - Open **Reports**, apply a filter, click **Print-Friendly View**, and **Download CSV**.
2. **Logout & Test Inactive Account:** `inactive.demo@canetrack.local` / `P@ssw0rd` -> show blocked login message.
3. **Login as Farm Recordkeeper:** `maria.recordkeeper@canetrack.local` / `P@ssw0rd`
   - Show Dashboard scoped only to `FARM-001` (Hacienda Mana-ul) and `FARM-002` (Hacienda Gusa North).
   - Show **User Management** is hidden (and `/users` returns `403 Forbidden`).
   - Show she can record activities/inputs/expenses/harvests ONLY on her assigned plots.

