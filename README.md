# CaneTrack — Sugarcane Production and Harvest Monitoring System

A functional, database-driven Laravel + MySQL web application designed for small-scale sugarcane farmers and authorized farm recordkeepers in **Negros Occidental, Philippines**. Built as a Minimum Viable Product (MVP) for a fourth-year Bachelor of Science in Information Systems academic research and development project.

---

## Technology Stack

- **Backend:** PHP 8.3+ with Laravel 13 (MVC, RESTful resource routing, Policies, Form Requests)
- **Database:** MySQL 8+ (InnoDB, foreign keys, indexes, decimal precision)
- **Frontend:** Laravel Blade, HTML5, CSS3, Vanilla JavaScript
- **UI Framework:** Bootstrap 5 & Bootstrap Icons (bundled locally via Vite)
- **Charts:** Chart.js 4
- **Testing:** PHPUnit 12

---

## Key Modules Implemented

1. **Authentication & User Management:** Secure login/logout, rate limiting, bcrypt password hashing, password reset workflow, profile management, account activation/deactivation, and Administrator user/farm assignment management. Public self-registration is disabled.
2. **Dynamic Dashboard:** Live MySQL KPI cards, recent activities, recent harvests, empty states, and three Chart.js visualizations (Harvest by Cropping Cycle, Recorded Expenses by Category, Harvest by Farm Plot).
3. **Farmer Management:** Complete CRUD, search/status filters, farmer profiles with linked farms/plots, and dependent-record deletion safeguards.
4. **Farm & Plot Management:** Complete CRUD for farms and sugarcane plots with text-only locations (no GIS), farmer association, recordkeeper assignments, and search/filtering.
5. **Cropping Cycle Management:** Planned, Active, Harvested, and Closed cycles assigned to plots with date validation and full historical retention.
6. **Cultivation Activity Monitoring:** Full CRUD for land preparation, planting, fertilizer application, weeding, irrigation, pest management, and other activities with plot-cycle ownership validation.
7. **Agricultural Input Monitoring:** Full CRUD with server-side BCMath calculation (`Total Input Cost = Quantity × Unit Cost`) and non-negative validation.
8. **Production Expense Monitoring:** Direct expense tracking with explicit **anti-double-counting protection** separating direct operational expenses from costs recorded in Agricultural Inputs.
9. **Harvest Monitoring:** Full CRUD supporting display units (`kg` and `tons`) normalized server-side into canonical kilograms (`kg`), with automatic per-plot, per-cycle, authorized-farm, and historical annual summaries.
10. **Reports & Record Retrieval:** Eight database-driven reports with multi-criteria filtering, print-friendly layout (`/reports/print`), and formula-safe CSV downloads (`/reports/export/csv`).

---

## Installation and Local Setup (Laragon / XAMPP / Local PHP + MySQL)

### Prerequisites
- PHP >= 8.3 (with `pdo_mysql`, `bcmath`, `mbstring`, `openssl` extensions)
- Composer >= 2.5
- MySQL >= 8.0 (or MariaDB compatible with Laravel)
- Node.js >= 20 and npm

### Step-by-Step Setup

1. **Clone or extract the repository:**
   ```bash
   cd C:\laragon\www\CaneTrack
   ```

2. **Install PHP and frontend dependencies:**
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **Configure environment variables:**
   Copy `.env.example` to `.env` (if not already present) and configure your local MySQL credentials:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Ensure your `.env` matches your local MySQL server:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=canetrack
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Create the MySQL database:**
   ```sql
   CREATE DATABASE canetrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

5. **Run migrations and fictional demonstration seeders:**
   ```bash
   php artisan migrate:fresh --seed
   ```

6. **Start the local development server:**
   ```bash
   php artisan serve
   ```
   Open **http://127.0.0.1:8000** in your browser.

---

## Explicitly Fictional Demonstration Accounts

The `DemoDataSeeder` populates **explicitly fictional** Negros Occidental farmers, farms, plots, cropping cycles, activities, inputs, expenses, and harvest records for local academic evaluation:

| Role | Email | Password | Access Scope |
|---|---|---|---|
| **Administrator** | `admin@canetrack.local` | `P@ssw0rd` | Full access to all farms, records, reports, and User Management |
| **Farm Recordkeeper 1** | `maria.recordkeeper@canetrack.local` | `P@ssw0rd` | Assigned to `FARM-001` (Hacienda Mana-ul) and `FARM-002` (Hacienda Gusa North) only |
| **Farm Recordkeeper 2** | `jose.recordkeeper@canetrack.local` | `P@ssw0rd` | Assigned to `FARM-003` (Hacienda Bongyod) and `FARM-004` (Hacienda Gusa South) only |
| **Inactive Account (Demo)** | `inactive.demo@canetrack.local` | `P@ssw0rd` | Deactivated — demonstrates login blocking |

> **Security Note:** These credentials exist only in `DemoDataSeeder` for local demonstration and must never be used in production deployments.

---

## Running Automated Tests

CaneTrack includes PHPUnit unit and feature tests covering all 10 MVP critical test areas:

```bash
php artisan test
```

Covered test suites:
- `tests/Unit/ProductionCalculationsUnitTest.php` — BCMath decimal input cost & harvest unit normalization
- `tests/Feature/AuthenticationAndAuthorizationTest.php` — Login/logout, password reset, inactive account enforcement, RBAC, profile management
- `tests/Feature/FarmerCrudTest.php` — Farmer CRUD, search, and dependent-farm deletion safeguard
- `tests/Feature/FarmAndPlotCrudTest.php` — Farm/plot CRUD, recordkeeper assignment, and deletion safeguards
- `tests/Feature/CroppingCycleTest.php` — Cycle creation, date-order validation, and status updates
- `tests/Feature/CultivationActivityTest.php` — Activity CRUD and plot-cycle ownership validation
- `tests/Feature/AgriculturalInputCalculationTest.php` — Auto total-cost calculation and negative-value rejection
- `tests/Feature/ExpenseAggregationTest.php` — Direct + Input expense aggregation without double-counting
- `tests/Feature/HarvestCalculationTest.php` — kg/MT normalization and plot/cycle/historical aggregation
- `tests/Feature/FarmAccessRestrictionTest.php` — Server-side farm-level isolation for Farm Recordkeepers
- `tests/Feature/ReportAndCsvExportTest.php` — All 8 reports, print views, filtering, and formula-safe CSV export

---

## Additional Documentation

- [Database Schema & Relationships](docs/DATABASE_SCHEMA.md)
- [System Architecture & Security Controls](docs/SYSTEM_ARCHITECTURE.md)
- [MVP Feature Checklist](docs/MVP_CHECKLIST.md)

---

## Known Limitations

- **Password Reset Email Delivery (Localhost):** Configured with `MAIL_MAILER=log` by default so reset links are written to `storage/logs/laravel.log` during offline/localhost testing unless an SMTP server is configured in `.env`.
- **Basic Expense Tracking:** Designed for operational expense recording rather than full double-entry bookkeeping, invoicing, or payroll tax accounting.
- **Manual Data Entry Only:** Harvest weights and field operations are entered manually; no automated weighbridge, IoT sensor, or sugar mill API integration is included in the MVP.
- **Text-Based Farm Locations:** Locations are stored as structured text addresses rather than GIS polygon coordinates.

## Future Development Recommendations

1. **Audit Trail Logging:** Add an immutable activity log recording who created, modified, or deleted each production record with timestamps and before/after diffs.
2. **Offline-First Mobile Field Entry (PWA):** Enable recordkeepers in low-connectivity barangays to queue field logs offline and synchronize when connectivity returns.
3. **Configurable SMTP / Email Notifications:** Connect production transactional email for password resets and periodic cycle reminders.
4. **Multi-Season Cost-per-Metric-Ton Benchmarking:** Expand reporting with comparative season-over-season cost-efficiency indicators derived strictly from historical recorded actuals.
5. **Document Attachments:** Allow attaching scanned weighbridge tickets and input purchase receipts to harvest and expense records.
