# CaneTrack — Complete Field & Sugarcane Terminology Guide

This guide explains **every form field, dropdown option, and sugarcane farming term** used across CaneTrack in plain language so you can understand and explain every screen clearly.

---

## 1. Farmers Module

| Field | Required? | What It Means | Example |
|---|---|---|---|
| **Farmer ID (`farmer_code`)** | Yes | Unique identification code for the farmer. Auto-suggested (`FRM-0001`, `FRM-0002`, etc.) so records don't get confused even if two farmers share a name. | `FRM-0001` |
| **Full Name** | Yes | Complete name of the small-scale sugarcane farmer / planter. | `Roberto M. Magalona` |
| **Contact Number** | Optional | Mobile or phone number of the farmer for coordination. | `09182341001` |
| **Address (Brgy. Matab-ang)** | Optional | The farmer's location within Barangay Matab-ang, Talisay City (Hacienda Mana-ul, Hacienda Gusa, Hacienda Bongyod, or Brgy. Matab-ang Proper). | `Hacienda Mana-ul, Brgy. Matab-ang, Talisay City, Negros Occidental` |
| **Registration Date** | Yes | Date the farmer was registered in CaneTrack. | `2026-01-15` |
| **Record Status** | Yes | **Active** = currently farming/participating; **Inactive** = temporarily not farming or archived (historical records remain readable). | `Active` |
| **Notes** | Optional | Extra remarks about the farmer. | `Cooperative smallholder planter` |

---

## 2. Farms & Farm Plots Module

### A. Farms
| Field | Required? | What It Means | Example |
|---|---|---|---|
| **Farm ID (`farm_code`)** | Yes | Unique code for the farm parcel. | `FARM-001` |
| **Farm Name** | Yes | Recognizable name of the farm. | `Hacienda Mana-ul Smallholder Farm` |
| **Assigned Farmer** | Yes | The registered farmer who owns or manages this farm. | `FRM-0001 — Roberto M. Magalona` |
| **Hacienda / Farm Location** | Yes | Official text-based hacienda location in Brgy. Matab-ang (`Hacienda Mana-ul`, `Hacienda Gusa`, or `Hacienda Bongyod`). No GIS map required. | `Hacienda Mana-ul — Brgy. Matab-ang, Talisay City` |
| **Total Area (ha)** | Optional | Total size of the farm in **hectares** (`1 hectare = 10,000 sq. meters`). If entered, the sum of all plots under this farm cannot exceed this number. | `5.50` |
| **Status** | Yes | **Active** = in production; **Inactive** = resting or not currently active. | `Active` |
| **Assign Farm Recordkeepers** | Optional | Which Farm Recordkeeper user accounts are allowed to view and record data for this farm. | `Maria Clara Dizon` |

### B. Farm Plots
A **Farm Plot** (also called a *block* or *lot*) is a specific subdivision of a farm where one sugarcane crop is planted and tracked at a time.

| Field | Required? | What It Means | Example |
|---|---|---|---|
| **Plot ID / Code** | Yes | Unique code for the plot. | `PLT-001` |
| **Plot Name** | Yes | Descriptive name of the block/lot. | `Mana-ul North Block A` |
| **Parent Farm** | Yes | The farm that this plot belongs to. | `FARM-001 — Hacienda Mana-ul Smallholder Farm` |
| **Area (Hectares)** | Yes | Size of this specific plot in hectares. | `2.75` |
| **Sugarcane Variety** | Optional | The sugarcane cultivar planted on this plot. Common Philippine / Negros varieties include **`Phil 2009-1969`**, **`VMC 84-524`** (Victorias Milling Company), **`Phil 8013`**, and **`Phil 99-1793`** (developed by SRA — Sugar Regulatory Administration). | `Phil 2009-1969` |
| **Plot Status** | Yes | **Active** = currently planted or ready for cropping; **Fallow** = intentionally left unplanted for a season so the soil can rest and recover nutrients; **Inactive** = out of use. | `Active` / `Fallow` |

---

## 3. Cropping Cycles Module

A **Cropping Cycle** represents one complete sugarcane growing season on a specific plot (typically **10 to 12 months** in Negros Occidental).

| Field | Required? | What It Means | Example |
|---|---|---|---|
| **Cycle Code** | Yes | Unique identifier for this season's cycle. | `CYC-2026-010` |
| **Cycle Name** | Yes | Human-readable label for the cycle (`CY` = Crop Year). | `CY 2026-2027 Plant Cane (North Block)` |
| **Assigned Farm Plot** | Yes | The exact plot where this cropping cycle takes place. | `PLT-001 — Mana-ul North Block A` |
| **Crop Type** | Optional | Indicates whether the sugarcane is freshly planted or regrown from previous roots (see explanation below). | `Plant Cane` / `1st Ratoon` |
| **Cycle Status** | Yes | Current stage of the cycle (see statuses below). | `Active` |
| **Planting Date** | Yes | Date the cane points (seedpieces) were planted—or for ratoon crops, the start date of ratoon regrowth/maintenance after the previous harvest. | `2026-02-01` |
| **Planned Harvest Date** | Yes | Target/estimated date when the cane will be mature enough to harvest (must be on or after Planting Date). | `2027-01-15` |
| **Actual Harvest Date** | Optional | The real date harvesting was completed (filled in once harvested). | `2027-01-20` |

### Understanding "Crop Type" in Sugarcane Farming
- **Plant Cane:** The **first crop** grown from freshly planted sugarcane seedpieces (*cane points* / *patdan*). Requires full land preparation (plowing, harrowing, furrowing) and planting.
- **1st Ratoon:** After harvesting Plant Cane, farmers do **not** immediately replant—new stalks naturally sprout from the underground roots (*stubble*) left in the soil. That second harvest is the **1st Ratoon**. It saves land preparation and seedpiece costs!
- **2nd Ratoon:** The third harvest regrown from the same roots after the 1st Ratoon.
- **3rd+ Ratoon:** Fourth or subsequent ratoon harvest. (After 2–3 ratoons, yield typically declines, so farmers plow the plot and start a fresh **Plant Cane** cycle.)

### Understanding "Cycle Status"
- **Planned:** Scheduled for an upcoming season; not yet planted/active (harvest cannot be logged yet).
- **Active:** Currently growing in the field; activities, inputs, expenses, and harvests can be recorded.
- **Harvested:** Cane has been harvested, though final hauling/expense entries may still be wrapped up.
- **Closed:** Season is completely finished and archived for historical comparison.

---

## 4. Cultivation Activities Module

Logs the actual **field work** performed on a plot during a cropping cycle.

| Field | Required? | What It Means | Example |
|---|---|---|---|
| **Farm Plot & Cropping Cycle** | Yes | Which plot and season the work was done on (selecting a plot automatically filters its cycles). | `PLT-001` / `CYC-2025-002` |
| **Activity Type** | Yes | Category of field work: **Land Preparation** (plowing/harrowing/furrowing), **Planting**, **Fertilizer Application**, **Weeding**, **Irrigation**, **Pest Management**, or **Other Cultivation Activity**. | `Weeding` |
| **Specify Other Activity** | Only if `Other` | Appears when *Other Cultivation Activity* is selected so you can name the exact operation (e.g., *Stubble Shaving*, *Trash Mulching*, *Off-Barring*, *Hilling-Up*). | `Stubble Shaving` |
| **Activity Date** | Yes | Date the field work was carried out. | `2026-03-12` |
| **Responsible Person** | Yes | Person or crew leader who performed or supervised the task. Uses autocomplete suggestions (farmers, users, past workers) while allowing you to type any seasonal worker's name. | `Ramon Reyes` |
| **Activity Description** | Yes | Clear details of what was done. | `Manual inter-row weeding and off-barring.` |
| **Remarks** | Optional | Weather, soil condition, or follow-up notes. | `Applied after light rain` |

---

## 5. Agricultural Inputs Module

Logs **physical materials** used on the farm and automatically calculates their cost.

| Field | Required? | What It Means | Example |
|---|---|---|---|
| **Input Name** | Yes | Name of the fertilizer, seedpiece, or chemical used (e.g., `Urea 46-0-0`, `Complete 14-14-14`, `Muriate of Potash 0-0-60`, `Cane Points`). | `Urea Fertilizer (46-0-0)` |
| **Category** | Yes | **Fertilizer**, **Planting Material**, **Agricultural Chemical** (herbicides/insecticides), or **Other Farm Input**. | `Fertilizer` |
| **Date Used** | Yes | Date the input was applied or used on the plot. | `2025-10-18` |
| **Quantity** | Yes | Amount used (must be greater than 0). | `14` |
| **Unit of Measurement** | Yes | Unit for the quantity: `bags` (usually 50 kg fertilizer sacks), `kg`, `liters`, **`lacsa`** (traditional Negros sugarcane unit = **10,000 cane points/seedpieces**), `bottles`, `packs`, `sacks`, `pieces`. | `bags` / `lacsa` |
| **Unit Cost (PHP)** | Yes | Price per single unit in Philippine Pesos (cannot be negative). | `1520.00` |
| **Total Input Cost** | Auto | Calculated automatically on the server: `Quantity × Unit Cost` (e.g., `14 × 1,520.00 = PHP 21,280.00`). | `PHP 21,280.00` |

---

## 6. Production Expenses Module

Logs **direct operational cash expenses** (services, wages, rentals, hauling) while preventing double-counting with Agricultural Inputs.

| Field | Required? | What It Means | Example |
|---|---|---|---|
| **Expense Category** | Yes | **Labor** (e.g., *tapas-karga* cutting/loading, weeding wages), **Land Preparation** (tractor rental), **Planting** (planting crew wages), **Fertilizer (Direct)**, **Farm Supplies** (bolos, sprayer nozzles, sacks), **Transportation & Hauling** (cane trucks to mill), or **Other Recorded Expenses**. | `Labor` |
| **Amount (PHP)** | Yes | Total peso amount spent (must be greater than 0). | `18400.00` |
| **Expense Date** | Yes | Date the expense was paid or incurred. | `2026-01-23` |
| **Description** | Yes | What the money paid for. | `Harvest cutting and loading (tapas-karga)` |
| **Link to Existing Agricultural Input** | Optional | **Leave as "None"** for regular labor, tractor, or hauling costs (Direct Operational Expense). Only select an input if you are logging an official receipt for an input already recorded in Agricultural Inputs—doing so marks it as **Linked to Input** and excludes it from the Combined Expense Total so it is **never counted twice**. | `None` (Direct Expense) |

---

## 7. Harvest Monitoring Module

Logs the **weight of sugarcane harvested** from a plot and cropping cycle.

| Field | Required? | What It Means | Example |
|---|---|---|---|
| **Harvest Date** | Yes | Date the cane was harvested/delivered (cannot be earlier than the cycle's Planting Date, and cannot be logged on a `Planned` cycle). | `2026-01-20` |
| **Harvest Quantity** | Yes | Weight harvested in the chosen unit (must be greater than 0). | `98.400` |
| **Unit of Measurement** | Yes | **Metric Tons (MT)** (`tons`, standard weighbridge unit for sugarcane trucks) or **Kilograms (kg)**. | `Metric Tons (MT)` |
| **Normalized Quantity (kg)** | Auto | Automatically converted and stored by the server in **kilograms** (`1 MT = 1,000 kg`) so mixed `kg` and `MT` entries can be accurately summed across plots, cycles, and years. | `98,400.000 kg` (`98.400 MT`) |
| **Remarks** | Optional | Weighbridge ticket number, truckload/batch number, or delivery notes. | `Batch 1 — weighbridge ticket #101` |

---

## 8. User Management Module (Admin Only)

| Field | Required? | What It Means | Example |
|---|---|---|---|
| **Role** | Yes | **Administrator** (manages all records, farmers, farms, plots, cycles, and users) or **Farm Recordkeeper** (records activities, inputs, expenses, and harvests only for assigned farms). | `Farm Recordkeeper` |
| **Account Status** | Yes | **Active** = can log in and use the system; **Inactive** = login blocked and any active session is immediately signed out. | `Active` |
| **Assign Authorized Farms** | For Recordkeepers | Checkboxes selecting which specific farms a Farm Recordkeeper can access. | `FARM-001`, `FARM-002` |

