# CaneTrack — Database Relationship Documentation

## Overview
CaneTrack uses a normalized MySQL (`utf8mb4_unicode_ci`) relational schema designed around **strict referential integrity**, **farm-level data isolation**, **accurate decimal arithmetic**, and **non-duplicated cost tracking**.

## Entity-Relationship Summary

```text
farmers (1) ──────────< farms (N) >──────────< users (M)   [via farm_user pivot]
                          │
                         (1)
                          │
                         (N)
                     farm_plots
                          │
                         (1)
                          │
                         (N)
                   cropping_cycles
        ┌─────────────┬───┴──────────┬──────────────────┐
        ▼             ▼              ▼                  ▼
cultivation_     agricultural_   production_       harvest_
 activities         inputs        expenses          records
                      │              ▲
                      └──(optional)──┘
                    agricultural_input_id (prevents double-counting)
```

## Tables and Constraints

| Table | Primary Key | Key Foreign Keys & Delete Rules | Key Constraints & Purpose |
|---|---|---|---|
| `users` | `id` | — | Stores `admin` and `recordkeeper` accounts with `is_active` flag and hashed passwords. |
| `farmers` | `id` | — | Unique `farmer_code`, `full_name`, optional contact/barangay, `registration_date`, `status`. |
| `farms` | `id` | `farmer_id -> farmers.id` (`RESTRICT`) | Unique `farm_code`, text-only `location`, optional `total_area_hectares`. |
| `farm_user` | `id` | `farm_id -> farms.id` (`CASCADE`), `user_id -> users.id` (`CASCADE`) | Unique composite `(farm_id, user_id)` assigning Farm Recordkeepers to authorized farms. |
| `farm_plots` | `id` | `farm_id -> farms.id` (`RESTRICT`) | Unique `plot_code`, `area_hectares` (`DECIMAL(8,2) UNSIGNED`), optional `sugarcane_variety`. |
| `cropping_cycles` | `id` | `farm_plot_id -> farm_plots.id` (`RESTRICT`) | Unique `cycle_code`, `planting_date`, `expected_harvest_date`, optional `actual_harvest_date`, `status` (`planned`, `active`, `harvested`, `closed`). |
| `cultivation_activities` | `id` | `farm_plot_id` (`RESTRICT`), `cropping_cycle_id` (`RESTRICT`), `recorded_by -> users.id` (`SET NULL`) | Tracks land prep, planting, fertilizer application, weeding, irrigation, pest management, and other activities. |
| `agricultural_inputs` | `id` | `farm_plot_id` (`RESTRICT`), `cropping_cycle_id` (`RESTRICT`), `recorded_by -> users.id` (`SET NULL`) | `quantity` (`DECIMAL(12,3) UNSIGNED`), `unit_cost` (`DECIMAL(12,2) UNSIGNED`), server-computed `total_cost` (`DECIMAL(14,2) UNSIGNED`). |
| `production_expenses` | `id` | `farm_plot_id` (`RESTRICT`), `cropping_cycle_id` (`RESTRICT`), `agricultural_input_id -> agricultural_inputs.id` (`SET NULL`), `recorded_by -> users.id` (`SET NULL`) | Direct operational expenses (`amount` `DECIMAL(12,2) UNSIGNED`). Optional `agricultural_input_id` marks receipt references already accounted for in `agricultural_inputs` so they are never double-counted. |
| `harvest_records` | `id` | `farm_plot_id` (`RESTRICT`), `cropping_cycle_id` (`RESTRICT`), `recorded_by -> users.id` (`SET NULL`) | Stores user display `quantity` + `unit` (`kg` or `tons`) and server-normalized `quantity_kg` (`DECIMAL(14,3) UNSIGNED`). |

## Integrity & Anti-Duplication Rules
1. **Dependent Record Safeguards:** All parent entities (`farmers`, `farms`, `farm_plots`, `cropping_cycles`) use `ON DELETE RESTRICT` at the database level AND explicit `hasDependentRecords()` controller checks that return clear UI messages before deletion.
2. **Plot-to-Cycle Consistency:** Server-side `FormRequest` validation verifies that every submitted `cropping_cycle_id` belongs to the submitted `farm_plot_id`.
3. **Decimal Precision:** All monetary totals (`AgriculturalInput::calculateTotalCost`) and harvest conversions (`HarvestRecord::convertToKilograms`) execute on the server using PHP `bcmath` functions.
4. **No Expense Double-Counting:**
   $$\text{Total Recorded Production Expenses} = \sum \text{Direct Expenses (unlinked)} + \sum \text{Agricultural Input Total Costs}$$
   Any `production_expenses` record with a non-null `agricultural_input_id` is retained for receipt traceability and excluded from the combined total.

