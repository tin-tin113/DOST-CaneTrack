# CaneTrack — MVP Feature Checklist

## Module 1 — Authentication & User Management
- [x] Secure login and logout with session regeneration and rate limiting
- [x] Password hashing (Bcrypt)
- [x] Password reset workflow (`/forgot-password`, `/reset-password/{token}`)
- [x] Role-based access control (`Administrator` and `Farm Recordkeeper`) enforced server-side via middleware & policies
- [x] Administrator user account creation, editing, deletion, and farm assignments
- [x] Account activation & deactivation toggle (blocks login & immediately logs out active sessions)
- [x] User profile and password self-management
- [x] Public self-registration disabled

## Module 2 — Dynamic Dashboard
- [x] Total registered farmers (scoped to authorized farms)
- [x] Total farms and farm plots
- [x] Active cropping cycles count
- [x] Total recorded agricultural inputs & total input cost
- [x] Total recorded production expenses (without double-counting)
- [x] Total recorded harvest quantities (kg & MT)
- [x] Recent cultivation activities & recent harvest records tables
- [x] Chart.js visualizations: Harvest by Cropping Cycle, Expenses by Category, Harvest by Farm Plot
- [x] Helpful empty states when no records exist

## Module 3 — Farmer Management
- [x] Register, view profile, edit, and delete farmers
- [x] Relationship safeguards preventing deletion when linked farms exist
- [x] Search and status filtering
- [x] Farmer-to-farm/plot association display

## Module 4 — Farm & Plot Management
- [x] Register, view, edit, and delete farms and farm plots
- [x] Assign farmers to farms and assign Farm Recordkeepers to farms
- [x] Text-based farm locations (no GIS mapping)
- [x] Search and filtering for both farms and plots
- [x] Dependent record deletion safeguards

## Module 5 — Cropping Cycle Management
- [x] Create, view, edit, and delete cropping cycles assigned to plots
- [x] Planting date, expected harvest date, and optional actual harvest date with date-order validation
- [x] Cycle lifecycle statuses: `Planned`, `Active`, `Harvested`, `Closed`
- [x] Historical cycles remain accessible with full linked production records

## Module 6 — Cultivation Activity Monitoring
- [x] Full CRUD for cultivation activities
- [x] Supports Land Preparation, Planting, Fertilizer Application, Weeding, Irrigation, Pest Management, Other
- [x] Enforces plot-to-cycle ownership and farm-level authorization
- [x] Search and filtering by plot, cycle, and activity type

## Module 7 — Agricultural Input Monitoring
- [x] Full CRUD for fertilizers, planting materials, agricultural chemicals, and other inputs
- [x] Server-side BCMath decimal calculation: `Total Input Cost = Quantity × Unit Cost`
- [x] Negative quantity and negative cost rejection

## Module 8 — Production Expense Monitoring
- [x] Full CRUD for direct production expenses
- [x] Filtering by category, farm plot, cropping cycle, and search
- [x] Anti-double-counting architecture separating direct expenses from Agricultural Inputs (plus optional linked receipt tracking excluded from grand sum)
- [x] Automatic summary: `Total Recorded Production Expenses = Direct Expenses + Agricultural Input Costs (No Duplication)`

## Module 9 — Harvest Monitoring
- [x] Full CRUD for harvest records
- [x] Display units (`kg`, `tons`) normalized server-side to canonical base unit (`kg`)
- [x] Automatic totals per plot, per cropping cycle, across authorized farms, and historical totals by year
- [x] Search and filtering

## Module 10 — Reports & Record Retrieval
- [x] 8 database-backed report types: Production Summary, Farmers, Farm Plots, Cropping Cycles, Cultivation Activities, Agricultural Inputs, Production Expenses, Harvest History
- [x] Filtering by farmer, farm plot, cropping cycle, date range, and category
- [x] Browser view, print-friendly layout (`/reports/print`), and CSV download (`/reports/export/csv`)

## Scope Exclusions Verified
- [x] No AI yield forecasting, IoT, automated irrigation, GIS, SMS, disease detection, soil/sugar lab testing, mill integration, national DB integration, accounting ledger, organic certification, or machinery fleet management.

