# CaneTrack — Forecasting Page & SARIMA Defense Reviewer

> **Purpose of this Reviewer:** Complete study sheet for CaneTrack's **SARIMA Forecasting & AI Decision Support** module—covering what SARIMA is, how it works inside CaneTrack, data sources, live accuracy metrics, UI walkthrough, security/audit controls, and ready-to-speak panelist answers.

---

## 1. What Is SARIMA? (Plain + Academic Explanation)

**SARIMA** stands for **Seasonal Autoregressive Integrated Moving Average**—a classical statistical time-series forecasting model widely used in agriculture, economics, and supply-chain planning when data repeats a regular seasonal cycle.

### Why Sugarcane Needs *Seasonal* ARIMA
Sugarcane production in **Negros Occidental / Western Visayas** does not stay flat across the year:
- **Peak Milling Season:** November – April (Q4 & Q1) → high harvest tonnage and hauling/labor costs.
- **Off-Season / Cultivation:** June – September (Q2 & Q3) → sharp dip in harvest volume while land prep and ratoon care occur.

A simple average or straight trend line misses this yearly wave. **SARIMA** explicitly learns both **short-term momentum** and **repeating yearly seasons**.

### Breaking Down `SARIMA(p, d, q)(P, D, Q, s)`

| Symbol | Component | Plain-English Meaning |
|---|---|---|
| **`p`** | Non-seasonal Autoregressive (AR) | Uses the last `p` periods' actual values to predict the next period (short-term momentum). |
| **`d`** | Non-seasonal Differencing (I) | Subtracts consecutive periods `d` times to remove upward/downward drift (makes the series stationary). |
| **`q`** | Non-seasonal Moving Average (MA) | Uses the last `q` forecast errors to correct short-term shocks. |
| **`P`** | Seasonal Autoregressive | Looks at the **same month/quarter last year** (`t - s`) to predict this year's matching period. |
| **`D`** | Seasonal Differencing | Subtracts this period from the same period last year to stabilize repeating seasonal swings. |
| **`Q`** | Seasonal Moving Average | Adjusts for unexpected forecast errors from the same season last year. |
| **`s`** | Seasonal Period | Length of one full seasonal cycle: **`s = 12`** for monthly data (12 months/year) or **`s = 4`** for quarterly data (4 quarters/year). |

**Example from CaneTrack:** `SARIMA(0,0,1)(1,1,0,4)` on quarterly PSA data means:
- Short-term `(0,0,1)`: 1 moving-average error correction term.
- Seasonal `(1,1,0,4)`: 1 seasonal lag (`P=1`), 1 year-over-year seasonal difference (`D=1`), repeating every **`s = 4` quarters**.
- **You do NOT pick these numbers by hand**—CaneTrack's Python engine automatically tests 8 candidate orders and selects the winner using out-of-sample backtesting.

### Why SARIMA Instead of Linear Regression or Deep Learning (LSTM)?
1. **Linear Regression** draws a straight line and ignores yearly sugarcane milling cycles.
2. **Deep Learning (LSTM / Neural Nets)** typically requires thousands of data points and heavy compute; farm-level agricultural histories usually have **15 to 60 periods**.
3. **SARIMA** is mathematically built for small-to-medium seasonal time series, runs in ~1–2 seconds on CPU, is transparent/interpretable for academic review, and outputs calibrated **95% prediction/confidence intervals**.

---

## 2. How SARIMA Works Inside CaneTrack (End-to-End Architecture)

```mermaid
flowchart TD
    A["User Configures Forecast\n(Scope, Metric, Frequency, Horizon)"] --> B["ForecastController\n(Auth & Farm-Scope Check)"]
    B --> C{"Data Source?"}
    C -- "PSA Benchmark" --> D["PsaSugarcaneBenchmark\n36 Quarters (2015–2023)"]
    C -- "Farm Database" --> E["SarimaForecastService\nAggregates Harvest MT or Non-Duplicated Expenses\n+ Excludes In-Progress Current Period"]
    D --> F["Python scripts/sarima_forecast.py\n(JSON via stdin/stdout)"]
    E --> F
    F --> G["Regularize Gaps & Check Series Length (n)"]
    G --> H{"n >= 2 * s?"}
    H -- "Yes (Full SARIMA)" --> I["Test 8 Candidate SARIMA Orders\nHoldout Backtest -> Lowest RMSE Wins\nRefit on Full Series + 95% CI"]
    H -- "No (6 <= n < 2*s)" --> J["Fallback 1: Non-Seasonal ARIMA\n+ Limited History Warning"]
    H -- "No (3 <= n < 6)" --> K["Fallback 2: Weighted Moving Average\n+ Limited History Warning"]
    I --> L["AiAdvisoryService\nGemini 3.5 Flash-Lite -> 2.5 Flash-Lite -> 2.5 Flash\n-> Smart Offline Advisor Fallback"]
    J --> L
    K --> L
    L --> M["Save ForecastRun (Auditable)\nRender Chart.js, KPIs, Table, Print PDF & CSV"]
```

### Key Code Files & Responsibilities

| File | Role in CaneTrack |
|---|---|
| `app/Http/Controllers/ForecastController.php` | Handles viewing, generating, auto-refreshing on new farm records, Print Report (`print`), CSV download (`exportCsv`), live AI regeneration (`regenerateAi`), Ask AI Q&A (`askAi`), and Admin-only deletion (`destroy`). |
| `app/Services/SarimaForecastService.php` | Aggregates database harvests (`quantity_kg / 1000` → MT) or anti-double-counted expenses (`directOnly()` + `AgriculturalInput`), drops the incomplete current period so partial entries don't skew accuracy, loads PSA benchmarks, and executes the Python script via `Process::timeout()`. |
| `scripts/sarima_forecast.py` | Runs `statsmodels.tsa.statespace.sarimax.SARIMAX`, regularizes missing periods, runs holdout backtesting across 8 candidate SARIMA orders, computes MAE/RMSE/MAPE/WAPE/AIC, and outputs forecast + 95% confidence bounds (floored at `0`). |
| `app/Services/AiAdvisoryService.php` | Translates SARIMA results into plain English or Hiligaynon summaries, prioritized farm actions, and 4–6 sentence interactive Q&A. Uses automatic retry + fallback chain (`gemini-3.5-flash-lite` → `gemini-2.5-flash-lite` → `gemini-2.5-flash` → Smart Offline Advisor). |
| `app/Models/ForecastRun.php` | Eloquent model storing each forecast snapshot, `scopeAccessibleBy($user)` isolation, `projectedTotal()`, `peakForecastPeriod()`, and `Auditable` logging into `audit_logs`. |
| `resources/views/forecasts/index.blade.php` | Interactive Forecasting dashboard (Settings, KPIs, Chart.js with Forecast Zone, Breakdown Table, AI Advisor, History, Academic Reference). |
| `resources/views/forecasts/print.blade.php` | Official print/PDF forecast report matching CaneTrack's Reports module layout. |

### The 8 Candidate SARIMA Orders Tested Automatically
Inside `fit_best_sarima()` (`scripts/sarima_forecast.py`), CaneTrack tests:
1. `(1,0,0)(1,1,0,s)` — AR(1) + Seasonal AR(1) with seasonal differencing
2. `(0,0,1)(1,1,0,s)` — MA(1) + Seasonal AR(1) with seasonal differencing
3. `(1,0,1)(1,1,0,s)` — ARMA(1,1) + Seasonal AR(1) with seasonal differencing
4. `(1,0,0)(0,1,1,s)` — AR(1) + Seasonal MA(1) with seasonal differencing
5. `(1,1,0)(1,0,0,s)` — Differenced AR(1) + Seasonal AR(1)
6. `(0,1,1)(1,0,0,s)` — Differenced MA(1) + Seasonal AR(1)
7. `(1,1,1)(1,1,0,s)` — Full ARIMA(1,1,1) + Seasonal AR(1)
8. `(0,1,1)(0,1,1,s)` — Classic "Airline Model" (differenced MA + seasonal MA)

**Why Out-of-Sample RMSE Instead of Raw AIC?**
Comparing raw AIC across models with different differencing orders (`d` and `D`) is statistically invalid because differencing changes the effective sample size and likelihood scale (Hyndman & Athanasopoulos). CaneTrack avoids that trap by holding out the last 3–6 periods, forecasting them blindly, picking the candidate with the **lowest out-of-sample RMSE**, and then refitting that winning order on the full series.

---

## 3. Data Sources & Honesty Guide

CaneTrack intentionally supports **two distinct data sources**:

1. **Official Government Benchmark — PSA OpenSTAT (Real Data)**
   - **Source:** Philippine Statistics Authority (PSA OpenSTAT) — *"Major Crops: Volume of Production, by Region, Quarter, and Semester"* (`database/seeders/PsaBenchmarkSeeder.php`).
   - **Scope:** Region VI (Western Visayas, including Negros Occidental pre-2024 NIR split), *Sugarcane for Centrifugal Sugar*.
   - **Size:** **36 continuous quarters** (`2015 Q1 – 2023 Q4`, 9 full seasonal cycles).
   - **Role:** Proves the SARIMA engine works on authentic government agricultural data with real weather and milling volatility.
2. **CaneTrack Operational Database (Seeded Benchmark + Live User Records)**
   - **Source:** `database/seeders/HistoricalForecastSeeder.php` (47 continuous monthly periods, `2023-01` to `2026-11`, modeled on the Negros Occidental milling calendar) plus live harvest/expense records entered by users.
   - **Role:** Demonstrates the complete farm-level pipeline for Brgy. Matab-ang smallholder farms that currently keep paper notebooks. As farmers record real harvests/expenses in CaneTrack, `shouldAutoGenerate()` automatically retrains on their actual data.

---

## 4. Accuracy Metrics & Actual CaneTrack Backtest Results

### Metric Definitions
- **MAE (Mean Absolute Error):** Average prediction miss in original units (`MT` or `PHP`). Easy to interpret physically.
- **RMSE (Root Mean Square Error):** Square root of average squared errors; penalizes large misses more heavily. Used by CaneTrack to select the winning SARIMA order.
- **MAPE (Mean Absolute Percentage Error):** Average percentage error across held-out test periods. Rated using **Lewis (1982)**:
  - **`< 10%`** → **High Accuracy**
  - **`10% – 20%`** → **Good Accuracy**
  - **`20% – 50%`** → **Reasonable Accuracy**
  - **`> 50%`** → **Low Accuracy (High Volatility)**
- **WAPE (Weighted Absolute Percentage Error):** Total absolute error divided by total actual volume (`SUM(|actual - pred|) / SUM(|actual|)`). Automatically replaces MAPE as the headline percentage metric whenever off-season periods approach zero (`< 15%` of mean), preventing division-by-near-zero inflation.
- **95% CI (Confidence / Prediction Interval):** Computed via `statsmodels`'s `get_forecast().conf_int(alpha=0.05)` (`forecast ± 1.96 × SE`), floored at `0`.

### Exact Live Results in CaneTrack

| Dataset / Scope | Periods (`n`) | Winning SARIMA Model | Holdout Test | MAE | RMSE | MAPE | WAPE | Rating |
|---|---|---|---|---|---|---|---|---|
| **PSA OpenSTAT — Western Visayas (Real Data)** | 36 quarters | `SARIMA(0,0,1)(1,1,0,4)` | 6 quarters | 788,555 MT | 857,502 MT | **34.39%** | **22.83%** | **Reasonable Accuracy** |
| **CaneTrack DB — Harvest (Quarterly)** | 15 quarters | `SARIMA(1,0,0)(0,1,1,4)` | 3 quarters | 101.31 MT | 101.84 MT | **13.91%** | **10.14%** | **Good Accuracy** |
| **CaneTrack DB — Harvest (Monthly)** | 47 months | `SARIMA(1,1,0)(1,0,0,12)` | 6 months | 48.97 MT | 74.81 MT | **32.79%** | **23.15%** | **Reasonable Accuracy** |
| **CaneTrack DB — Expenses (Monthly)** | 47 months | `SARIMA(1,1,0)(1,0,0,12)` | 6 months | ₱8,450.55 | ₱8,734.72 | **5.88%** | **5.82%** | **High Accuracy** |

---

## 5. Complete UI Walkthrough of the Forecasting Page

Your Forecasting page uses a **two-layer UX design**: **plain, farmer-friendly language up front**, with **full statistical proof 1 hover or 1 click away** for panelists.

1. **Auto-Refresh Alert Banner (Conditional):** Appears automatically whenever a new harvest/expense/input record was logged since the previous forecast—explaining the exact **Reason / Trigger** and **Forecast Impact** (`Previous Total → New Total` with `%` delta).
2. **Compact 1-Row Forecast Settings:**
   - **Farm / Data Source** (`PSA OpenSTAT — Western Visayas` or All/Individual Farms), **What to Forecast** (`Harvest Yield (MT)` or `Production Expenses (PHP)`), **Time Interval** (`Monthly` / `Quarterly`), **How Far Ahead** (`3–12` periods), and **Generate** button.
   - Picking PSA automatically locks Metric (`Harvest MT`) and Interval (`Quarterly`) with lock icons and a concise green benchmark note.
   - Collapsible **How SARIMA + AI Works** 3-step pipeline keeps KPIs and charts above the fold.
3. **Active Run Context Line:** Single compact bar showing Data Source badge (`Official PSA OpenSTAT Data` vs. `CaneTrack Farm Records`), scope, metric, interval, Run #, and timestamp.
4. **4 Farmer-First KPI Cards:**
   - **Card 1 — Projected Total:** Combined forecast sum across the chosen horizon.
   - **Card 2 — Busiest Upcoming Period (Peak):** Exact peak month/quarter and expected volume/spend.
   - **Card 3 — Forecast Basis:** Plain headline (`15 Past Quarters · Yearly seasonal pattern detected`) + **instant Bootstrap 5 hover tooltip** showing exact `SARIMA(p,d,q)(P,D,Q,s)` and how it was selected.
   - **Card 4 — Forecast Accuracy Check:** Plain headline (`Good Accuracy`) + `Avg. error: 10.38% (±37.9 MT)` + **instant Bootstrap 5 hover tooltip** with plain-English interpretations of `MAPE`, `WAPE`, `MAE`, `RMSE`, plus a `?` button that jumps straight to the bottom Academic Reference.
5. **Past Records vs. SARIMA Forecast Chart (Chart.js 4):**
   - Solid dark green line (**Actual**), dashed amber line (**Forecast**), translucent band (**Expected Range** / 95% confidence), and a vertical dashed **FORECAST** zone divider.
   - **History Window Toggle** (`All` | `Last 24` | `Last 12` or `All` | `Last 16` | `Last 8`) to zoom into recent seasons.
6. **Forecast Breakdown Table:**
   - Columns: `Upcoming Period` (with amber **Peak** badge on the highest period), `Expected Value`, `vs. Prev` (`↑`/`↓ %` trend), `Low Estimate`, `High Estimate`, and a **Total Projected** footer.
   - Header actions: **Export CSV** (formula-injection safe via `CsvExportService`) and **Print** (opens official `forecasts/print.blade.php` PDF report).
7. **AI Farm Advisor Panel (Sticky Right Column):**
   - Displays **Executive Summary** and prioritized **Recommended Farm Actions** (`High Priority`, `Medium Priority`, `Advisory`) in **English or Hiligaynon**.
   - **Regenerate** button for live re-generation with inline error handling.
   - **Ask AI About This Forecast:** Context-aware starter chips (harvest vs. expense questions) + scrollable multi-turn Q&A thread (4–6 sentence practical answers with buffer tips).
   - **Resilient AI Failover:** Primary `gemini-3.5-flash-lite` → retry on `503`/`429` → `gemini-2.5-flash-lite` → `gemini-2.5-flash` → Smart Offline Advisor.
8. **Saved Forecast History:**
   - Lists the last 10 runs with `Generated On`, `Target & Scope`, `Projected Total`, `Avg. Error`, `AI Engine`, and actions (`View`, `Print`, and **Admin-only Delete** tracked in **Audit Logs**).
9. **Methodology & Metric Guide (For Academic Reference):**
   - Collapsible bottom card displaying **Active Forecast Technical Details** (fitted `SARIMA` order, `s`, training & holdout count, `MAPE`, `WAPE`, `MAE`, `RMSE`, `AIC`), conceptual explanations, scope/limitations, and academic citations (*PSA OpenSTAT*, *Lewis 1982*, *Hyndman & Athanasopoulos*).

---

## 6. Top 12 Panelist Questions & Ready-to-Speak Answers

1. **Q: What is SARIMA and why did you choose it?**  
   **A:** *"SARIMA stands for Seasonal Autoregressive Integrated Moving Average. Sugarcane in Negros Occidental follows a repeating yearly milling season—peaking in Q1/Q4 and dipping in Q2/Q3. SARIMA explicitly captures both short-term trends `(p,d,q)` and yearly seasonal patterns `(P,D,Q,s)` without needing massive datasets like deep learning."*

2. **Q: How do you select the SARIMA parameters `(p,d,q)(P,D,Q,s)`?**  
   **A:** *"Our Python script automatically tests 8 candidate SARIMA configurations using out-of-sample holdout backtesting—holding out the last 3 to 6 periods, measuring RMSE, selecting the lowest-error order, and then refitting that winning order on the full series."*

3. **Q: Is your forecasting accurate, and do you have real data?**  
   **A:** *"We validate on two clearly separated sources: real government data from PSA OpenSTAT (Region VI Western Visayas, 2015–2023, 36 quarters), where SARIMA achieves **Reasonable Accuracy** on the Lewis (1982) scale (34.39% MAPE, 22.83% WAPE — roughly 77% total volume accuracy despite real off-season weather swings), and farm-level seeded benchmark data modeled on Negros Occidental milling cycles (13.91% MAPE on quarterly harvests, 5.88% MAPE on monthly expenses) to prove the farm-level pipeline until farmers accumulate multi-year digital logs."*

4. **Q: Why is PSA MAPE (34.39%) higher than WAPE (22.83%)?**  
   **A:** *"Because sugarcane drops sharply in off-season Q3 (as low as ~250k MT vs. ~6M MT in peak quarters). Standard MAPE divides error by each quarter's actual value, so small off-season shifts inflate MAPE. WAPE weights error by total tonnage, giving a fairer picture of overall volume accuracy."*

5. **Q: Does Gemini AI predict the harvest numbers?**  
   **A:** *"No—SARIMA computes 100% of the forecast numbers, confidence intervals, and error metrics in Python. Google Gemini only translates those verified statistical results into plain English or Hiligaynon farm advice and answers farmer questions grounded strictly in that run's JSON data."*

6. **Q: What happens if the internet is slow or Gemini returns an error (like HTTP 503) during farm use?**  
   **A:** *"We built a multi-layer failover chain: if the primary Gemini model returns a transient `503` or `429`, CaneTrack retries once, then automatically fails over to backup Gemini models (`gemini-2.5-flash-lite`, `gemini-2.5-flash`), and if completely offline, falls back seamlessly to our deterministic Smart Offline Advisor so the forecast never crashes."*

7. **Q: What does the 95% Expected Range (95% CI) mean, and is it mathematically valid?**  
   **A:** *"Yes—it is computed directly by Python `statsmodels` via `get_forecast().conf_int(alpha=0.05)` using the SARIMA Kalman filter standard error, floored at zero since harvests and expenses cannot be negative. It gives farmers conservative (Low) and peak (High) bounds for budgeting and truck booking."*

8. **Q: Why did you hide `SARIMA(0,0,1)(1,1,0,4)` from the big KPI headline?**  
   **A:** *"Because our primary end users are smallholder farmers in Brgy. Matab-ang—seeing `15 Past Quarters` and `Good Accuracy (Avg. error: 10.38%)` is immediately understandable to them, while evaluators still have full technical transparency via hover tooltips, the Methodology & Metric Guide, the Official Print Report, and CSV exports."*

9. **Q: What happens if a new farm only has a few months of records?**  
   **A:** *"Full seasonal SARIMA requires at least two full seasonal cycles (`n >= 24` months or `n >= 8` quarters). For newer farms with 6–23 months, CaneTrack automatically falls back to non-seasonal ARIMA; for 3–5 periods, Weighted Moving Average—always displaying a yellow Limited History warning banner."*

10. **Q: Why do you exclude the current month/quarter when training?**  
    **A:** *"Because the current period is still in progress. Including partial mid-month entries would create a fake end-of-series drop that distorts SARIMA's trend and backtest error."*

11. **Q: Why allow deletion in Saved Forecast History?**  
    **A:** *"Forecast runs are analytical snapshots—deleting an old experimental run never affects actual harvest or expense records. Deletion is restricted strictly to Administrators (`403 Forbidden` for Recordkeepers), and `ForecastRun` uses CaneTrack's `Auditable` trait so every creation and deletion is permanently logged in Audit Logs."*

12. **Q: What are the limitations of your forecasting module and your future recommendations?**  
    **A:** *"Our current SARIMA model is univariate—it learns strictly from historical yield and expense series and does not include exogenous factors such as rainfall, typhoons, El Niño, soil fertility, or sugar mill pricing (LKG/TC). In future versions, upgrading to **SARIMAX** with PAGASA weather data and SRA mill pricing would further improve accuracy."*

---

## 7. Quick 3-Minute Live Demo Flow (Forecasting Module)

1. **Open Forecasts (`/forecasts`):** Point out the clean 1-row settings bar, 4 plain-language KPI cards, Chart with shaded `FORECAST` zone, and Breakdown Table with `Peak` highlight & `vs. Prev %`.
2. **Hover Card #3 & Card #4:** Show panelists the instant Bootstrap 5 technical tooltips (`SARIMA(...)`, `MAPE`, `WAPE`, `MAE`, `RMSE`) and click `?` to open the **Methodology & Metric Guide** with live Active Forecast Technical Details.
3. **Switch Scope → `PSA OpenSTAT — Western Visayas (2015–2023)`:** Point out how Metric & Time Interval auto-lock to Quarterly Harvest MT, click **Generate**, and demonstrate real government-data forecasting.
4. **Toggle `EN | HIL`:** Show the Hiligaynon localization, then click a starter question in **Ask AI** (e.g., *Paathag sang Katukma*) to show a live grounded 4–6 sentence Hiligaynon reply.
5. **Click `Print` & `Export CSV`:** Show the official CaneTrack Forecast Report PDF layout and safe CSV export.
6. **Open Audit Logs (as Admin):** Show that generated/deleted `ForecastRun` snapshots are automatically audited.

