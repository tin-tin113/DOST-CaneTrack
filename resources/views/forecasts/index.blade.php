@extends('layouts.app')

@section('title', __('canetrack.forecasts.title'))
@section('page_title', __('canetrack.forecasts.page_title'))
@section('page_subtitle', __('canetrack.forecasts.page_subtitle'))

@push('styles')
<style>
    .ct-forecast-chart-box {
        height: clamp(270px, 42vh, 370px);
        position: relative;
    }
    .ct-seasonal-chart-box {
        height: clamp(235px, 34vh, 300px);
        position: relative;
    }
    .ct-peak-row {
        background-color: rgba(217, 119, 6, 0.08) !important;
    }
    .ct-ai-thread {
        max-height: 260px;
        overflow-y: auto;
    }
    .ct-window-btn.active {
        background-color: var(--ct-primary) !important;
        color: #fff !important;
        border-color: var(--ct-primary) !important;
    }
    .ct-tooltip-wide .tooltip-inner {
        max-width: 320px;
        text-align: left;
        padding: 0.6rem 0.75rem;
        font-size: 0.74rem;
        line-height: 1.45;
    }
    @media (min-width: 992px) {
        .ct-ai-sticky {
            position: sticky;
            top: 1rem;
        }
    }
    @media print {
        .no-print {
            display: none !important;
        }
        .ct-ai-sticky {
            position: static !important;
        }
        .ct-card, .ct-kpi-card {
            box-shadow: none !important;
            break-inside: avoid;
        }
    }
</style>
@endpush

@section('content')
    @if(!empty($autoRefreshed) && $activeRun)
        @php
            $isExpBanner = $activeRun->target_metric === \App\Models\ForecastRun::METRIC_EXPENSES_PHP;
            $fmtBanner = fn (float $v): string => $isExpBanner
                ? 'PHP '.number_format($v, 2)
                : number_format($v, 2).' MT';
        @endphp
        <div class="alert alert-success d-flex align-items-start gap-2 mb-3" role="alert">
            <i class="bi bi-arrow-repeat fs-5 mt-1"></i>
            <div class="small flex-grow-1">
                <div class="fw-semibold">
                    Forecast Automatically Updated (Run #{{ $activeRun->id }} &middot; {{ $activeRun->created_at->format('M d, Y h:i A') }})
                </div>
                @if(!empty($autoRefreshSummary))
                    <div class="mt-1">
                        <strong>Reason / Trigger:</strong>
                        @if($autoRefreshSummary['trigger_count'] > 0)
                            {{ $autoRefreshSummary['trigger_count'] }} {{ $autoRefreshSummary['trigger_action'] ?? 'updated' }} {{ $autoRefreshSummary['trigger_type'] }} since Run #{{ $autoRefreshSummary['previous_run_id'] }}
                        @else
                            Underlying historical data changed since Run #{{ $autoRefreshSummary['previous_run_id'] }}
                        @endif
                        @if(!empty($autoRefreshSummary['trigger_items']))
                            &mdash; {{ implode('; ', $autoRefreshSummary['trigger_items']) }}
                            @if($autoRefreshSummary['trigger_count'] > count($autoRefreshSummary['trigger_items']))
                                (+{{ $autoRefreshSummary['trigger_count'] - count($autoRefreshSummary['trigger_items']) }} more)
                            @endif
                        @endif
                    </div>
                    <div class="mt-1">
                        <strong>Forecast Impact:</strong>
                        Projected Total changed from <strong>{{ $fmtBanner($autoRefreshSummary['previous_total']) }}</strong>
                        &rarr; <strong>{{ $fmtBanner($autoRefreshSummary['new_total']) }}</strong>
                        @php
                            $sign = $autoRefreshSummary['delta'] > 0 ? '+' : '';
                            $deltaDisplay = $isExpBanner
                                ? $sign.'PHP '.number_format($autoRefreshSummary['delta'], 2)
                                : $sign.number_format($autoRefreshSummary['delta'], 2).' MT';
                        @endphp
                        ({{ $deltaDisplay }}@if($autoRefreshSummary['delta_pct'] !== null) / {{ $sign }}{{ number_format($autoRefreshSummary['delta_pct'], 1) }}%@endif)
                    </div>
                    @if(!empty($autoRefreshSummary['only_current_period']))
                        <div class="mt-1 text-muted">
                            <i class="bi bi-info-circle me-1"></i>
                            Note: The newly added record falls in the still-in-progress current period, which is excluded from SARIMA training until the period finishes so partial data does not distort accuracy.
                        </div>
                    @endif
                @else
                    <div class="mt-1">Initial forecast was generated automatically from your CaneTrack database records.</div>
                @endif
            </div>
        </div>
    @endif

    <!-- Forecast Settings Card (Compact Single Row Above the Fold) -->
    <div class="ct-card mb-3 no-print">
        <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-sliders text-primary-ct"></i>
                <span class="fw-semibold">{{ __('canetrack.forecasts.settings_title') }}</span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <button class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.74rem;" type="button" data-bs-toggle="collapse" data-bs-target="#pipelineOverview" aria-expanded="false" aria-controls="pipelineOverview">
                    <i class="bi bi-diagram-3 me-1"></i>{{ __('canetrack.forecasts.how_it_works') }}
                </button>
            </div>
        </div>

        <!-- Collapsible 3-Step Pipeline Overview -->
        <div class="collapse border-bottom bg-light" id="pipelineOverview">
            <div class="p-3">
                <div class="row g-2">
                    <div class="col-md-4">
                        <div class="bg-white rounded-3 border border-start border-4 p-2 h-100 d-flex align-items-start gap-2" style="border-left-color: var(--ct-primary) !important;">
                            <span class="badge bg-primary-soft rounded-pill mt-1">1</span>
                            <div>
                                <div class="fw-semibold small text-dark">{{ __('canetrack.forecasts.step1_title') }}</div>
                                <div class="text-muted" style="font-size: 0.78rem;">{{ __('canetrack.forecasts.step1_desc') }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="bg-white rounded-3 border border-start border-4 p-2 h-100 d-flex align-items-start gap-2" style="border-left-color: #d97706 !important;">
                            <span class="badge badge-soft-warning rounded-pill mt-1">2</span>
                            <div>
                                <div class="fw-semibold small text-dark">{{ __('canetrack.forecasts.step2_title') }}</div>
                                <div class="text-muted" style="font-size: 0.78rem;">{{ __('canetrack.forecasts.step2_desc') }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="bg-white rounded-3 border border-start border-4 p-2 h-100 d-flex align-items-start gap-2" style="border-left-color: #0284c7 !important;">
                            <span class="badge badge-soft-info rounded-pill mt-1">3</span>
                            <div>
                                <div class="fw-semibold small text-dark">{{ __('canetrack.forecasts.step3_title') }}</div>
                                <div class="text-muted" style="font-size: 0.78rem;">{{ __('canetrack.forecasts.step3_desc') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="small text-muted mt-2 pt-2 border-top" style="font-size: 0.75rem;">
                    <i class="bi bi-arrow-repeat text-primary-ct me-1"></i>
                    {{ __('canetrack.forecasts.auto_updates') }} &middot; Seasonal SARIMA uses &ge; 24 monthly periods (<em>s</em> = 12) or &ge; 8 quarterly periods (<em>s</em> = 4).
                </div>
            </div>
        </div>

        <div class="card-body py-2 px-3">
            <form method="POST" action="{{ route('forecasts.store') }}" id="forecastForm" class="row g-2 align-items-end">
                @csrf

                @php
                    $defaultScope = old(
                        'scope',
                        $activeRun?->data_source === \App\Models\ForecastRun::SOURCE_PSA_BENCHMARK
                            ? \App\Models\PsaSugarcaneBenchmark::DATASET_REGION_VI
                            : (string) ($activeRun?->farm_id ?? '')
                    );
                @endphp

                <div class="col-md-6 col-xl-3">
                    <label for="scope" class="form-label mb-1 fw-semibold text-muted" style="font-size: 0.74rem;">{{ __('canetrack.forecasts.field_scope') }}</label>
                    <select id="scope" name="scope" class="form-select form-select-sm">
                        @if($hasPsaBenchmark)
                            <optgroup label="{{ __('canetrack.forecasts.group_psa') }}">
                                <option value="{{ \App\Models\PsaSugarcaneBenchmark::DATASET_REGION_VI }}" @selected($defaultScope === \App\Models\PsaSugarcaneBenchmark::DATASET_REGION_VI)>
                                    PSA OpenSTAT — Western Visayas (2015–2023)
                                </option>
                            </optgroup>
                        @endif
                        <optgroup label="{{ __('canetrack.forecasts.group_farms') }}">
                            <option value="" @selected($defaultScope === '')>{{ auth()->user()->isAdmin() ? __('canetrack.forecasts.all_registered_farms') : __('canetrack.forecasts.all_assigned_farms') }}</option>
                            @foreach($farms as $farm)
                                <option value="{{ $farm->id }}" @selected($defaultScope === (string) $farm->id)>
                                    {{ $farm->farm_code }} — {{ $farm->name }}
                                </option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>

                <div class="col-md-6 col-xl-2">
                    <label for="target_metric" class="form-label mb-1 fw-semibold text-muted d-flex align-items-center justify-content-between" style="font-size: 0.74rem;">
                        <span>{{ __('canetrack.forecasts.field_metric') }}</span>
                        <span id="metricLockBadge" class="text-muted d-none" style="font-size: 0.66rem;" title="{{ __('canetrack.forecasts.psa_locked_hint') }}">
                            <i class="bi bi-lock-fill"></i>
                        </span>
                    </label>
                    <select id="target_metric" name="target_metric" class="form-select form-select-sm">
                        @foreach($metrics as $key => $label)
                            <option value="{{ $key }}" @selected(old('target_metric', $activeRun?->target_metric ?? 'harvest_mt') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" id="target_metric_locked" name="target_metric" value="harvest_mt" disabled>
                </div>

                <div class="col-md-4 col-xl-2">
                    <label for="frequency" class="form-label mb-1 fw-semibold text-muted d-flex align-items-center justify-content-between" style="font-size: 0.74rem;">
                        <span>{{ __('canetrack.forecasts.field_frequency') }}</span>
                        <span id="freqLockBadge" class="text-muted d-none" style="font-size: 0.66rem;" title="{{ __('canetrack.forecasts.psa_locked_hint') }}">
                            <i class="bi bi-lock-fill"></i>
                        </span>
                    </label>
                    <select id="frequency" name="frequency" class="form-select form-select-sm">
                        @foreach($frequencies as $key => $label)
                            <option value="{{ $key }}" @selected(old('frequency', $activeRun?->frequency ?? 'monthly') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" id="frequency_locked" name="frequency" value="quarterly" disabled>
                </div>

                <div class="col-md-4 col-xl-2">
                    <label for="horizon" class="form-label mb-1 fw-semibold text-muted" style="font-size: 0.74rem;">{{ __('canetrack.forecasts.field_horizon') }}</label>
                    <select id="horizon" name="horizon" class="form-select form-select-sm">
                        @foreach([3, 4, 6, 8, 12] as $h)
                            <option value="{{ $h }}" data-horizon="{{ $h }}" @selected((int) old('horizon', $activeRun?->horizon ?? 6) === $h)>Next {{ $h }} Months</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 col-xl-3">
                    <button type="submit" id="generateForecastBtn" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-graph-up-arrow me-1"></i>{{ __('canetrack.forecasts.generate_btn') }}
                    </button>
                </div>

                <div id="scopeHelpNote" class="col-12 d-none text-success pt-1" style="font-size: 0.75rem;">
                    <i class="bi bi-patch-check-fill me-1"></i>
                    <strong>Regional Benchmark (PSA OpenSTAT, 2015–2023)</strong> &mdash; fixed to Quarterly Harvest Yield (MT).
                </div>
            </form>
        </div>
    </div>

    @if($activeRun)
        @php
            $isExpense = $activeRun->target_metric === \App\Models\ForecastRun::METRIC_EXPENSES_PHP;
            $isQuarterly = $activeRun->frequency === \App\Models\ForecastRun::FREQ_QUARTERLY;
            $periodUnit = $isQuarterly ? 'Quarters' : 'Months';
            $periodUnitSingular = $isQuarterly ? 'Quarter' : 'Month';
            $unitShort = $activeRun->unitShort();
            $fmtValue = fn (float $v): string => $isExpense
                ? 'PHP '.number_format($v, 2)
                : number_format($v, 2).' MT';
            $fmtPeriod = function (string $period) use ($isQuarterly): string {
                if ($isQuarterly && preg_match('/^(\d{4})-Q([1-4])$/', $period, $m)) {
                    return "Q{$m[2]} {$m[1]}";
                }
                if (preg_match('/^(\d{4})-(\d{2})$/', $period, $m)) {
                    return \Carbon\Carbon::createFromDate((int) $m[1], (int) $m[2], 1)->format('M Y');
                }

                return $period;
            };

            $peak = $activeRun->peakForecastPeriod();
            $peakPeriodCode = $peak['period'] ?? null;
            $runMetrics = $activeRun->metrics ?? [];
            $mape = $runMetrics['mape'] ?? null;
            $wape = $runMetrics['wape'] ?? null;
            $pctMetricLabel = $runMetrics['pct_metric_label'] ?? 'MAPE';
            $rating = $runMetrics['accuracy_rating'] ?? 'Not Available';
            $ratingBadge = match (true) {
                $mape === null => 'badge-soft-info',
                $mape < 10 => 'badge-soft-success',
                $mape < 20 => 'bg-primary-soft',
                $mape < 50 => 'badge-soft-warning',
                default => 'badge-soft-danger',
            };
            $ratingTextClass = match (true) {
                $mape === null => 'text-muted',
                $mape < 10 => 'text-success',
                $mape < 20 => 'text-primary-ct',
                $mape < 50 => 'text-warning-emphasis',
                default => 'text-danger',
            };
            $histSeries = $activeRun->historical_series ?? [];
            $histCount = count($histSeries);
            $lastHistoricalVal = $histCount > 0 ? (float) ($histSeries[$histCount - 1]['value'] ?? 0) : null;
            $windowShort = $isQuarterly ? 8 : 12;
            $windowMedium = $isQuarterly ? 16 : 24;
            $showWindowToggle = $histCount > $windowShort;
        @endphp

        @if($activeRun->is_fallback && $activeRun->model_notice)
            <div class="alert alert-warning d-flex align-items-start gap-2 mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                <div>
                    <strong>Limited Historical Series Notice:</strong> {{ $activeRun->model_notice }}
                </div>
            </div>
        @endif

        <!-- Compact Active Run Context Line -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 px-1 small text-muted">
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if($activeRun->data_source === \App\Models\ForecastRun::SOURCE_PSA_BENCHMARK)
                    <span class="badge badge-soft-success"><i class="bi bi-patch-check-fill me-1"></i>{{ __('canetrack.forecasts.badge_psa') }}</span>
                @else
                    <span class="badge bg-primary-soft"><i class="bi bi-database me-1"></i>{{ __('canetrack.forecasts.badge_db') }}</span>
                @endif
                <span class="fw-medium text-dark">{{ $activeRun->source_label }}</span>
                <span>&middot; {{ $activeRun->metricLabel() }}</span>
                <span>&middot; {{ ucfirst($activeRun->frequency) }} ({{ $activeRun->horizon }} {{ strtolower($periodUnit) }})</span>
            </div>
            <div style="font-size: 0.78rem;">
                Run #{{ $activeRun->id }} &middot; {{ $activeRun->created_at->format('M d, Y h:i A') }}
            </div>
        </div>

        <!-- Compact Balanced KPI Summary Cards -->
        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-xl-3">
                <div class="ct-kpi-card py-3 h-100">
                    <div class="ct-kpi-label">{{ __('canetrack.forecasts.kpi_total', ['count' => $activeRun->horizon, 'unit' => $periodUnitSingular]) }}</div>
                    <div class="ct-kpi-value mt-1">{{ $fmtValue($activeRun->projectedTotal()) }}</div>
                    <div class="text-muted mt-1" style="font-size: 0.78rem;">{{ __('canetrack.forecasts.kpi_total_sub', ['units' => strtolower($periodUnit)]) }}</div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="ct-kpi-card py-3 h-100">
                    <div class="ct-kpi-label">{{ __('canetrack.forecasts.kpi_peak') }}</div>
                    <div class="ct-kpi-value mt-1">{{ $peak ? $fmtPeriod($peak['period']) : '—' }}</div>
                    <div class="text-muted mt-1" style="font-size: 0.78rem;">
                        {{ __('canetrack.forecasts.kpi_peak_sub') }} <strong>{{ $peak ? $fmtValue((float) $peak['forecast']) : '—' }}</strong>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                @php
                    $basisInterp = $activeRun->is_fallback
                        ? 'Uses a baseline estimate until at least '.($isQuarterly ? '8 quarters' : '24 months').' of history are logged for full seasonal modeling.'
                        : 'Auto-selected the best yearly seasonal pattern (s = '.($isQuarterly ? '4 quarters/yr' : '12 months/yr').') from '.$activeRun->historical_count.' past '.strtolower($periodUnit).'.';
                    $basisTooltipHtml = '<strong>'.e($activeRun->model_used).'</strong><br>'
                        .e($basisInterp);
                @endphp
                <div
                    class="ct-kpi-card py-3 h-100"
                    data-bs-toggle="tooltip"
                    data-bs-placement="top"
                    data-bs-html="true"
                    data-bs-custom-class="ct-tooltip-wide"
                    data-bs-title="{{ $basisTooltipHtml }}"
                >
                    <div class="ct-kpi-label d-flex align-items-center justify-content-between gap-1">
                        <span>{{ __('canetrack.forecasts.kpi_model') }}</span>
                        <i class="bi bi-info-circle text-muted no-print" style="font-size: 0.72rem;"></i>
                    </div>
                    <div class="ct-kpi-value mt-1">{{ __('canetrack.forecasts.kpi_basis_value', ['count' => $activeRun->historical_count, 'units' => $periodUnit]) }}</div>
                    <div class="text-muted mt-1" style="font-size: 0.78rem;">
                        {{ $activeRun->is_fallback ? __('canetrack.forecasts.kpi_basis_fallback') : __('canetrack.forecasts.kpi_basis_seasonal') }}
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                @php
                    $maeVal = isset($runMetrics['mae']) ? (float) $runMetrics['mae'] : null;
                    $maePretty = $maeVal !== null
                        ? ($isExpense ? '±PHP '.number_format($maeVal, 0) : '±'.number_format($maeVal, 1).' MT')
                        : null;
                    $ratingPlainInterp = match (true) {
                        $mape === null => 'Not enough non-zero test periods to calculate percentage error.',
                        $mape < 10 => 'Very close to past actuals (<10% error).',
                        $mape < 20 => 'Reliable for seasonal planning (10–20% error).',
                        $mape < 50 => 'Moderate seasonal swing; use Low–High range (20–50% error).',
                        default => 'High past volatility; treat as a rough directional guide.',
                    };
                    $pctDesc = $pctMetricLabel === 'WAPE' ? '(total volume error)' : '(avg. % miss per period)';
                    $accuracyLines = [
                        '<strong>'.e($rating).'</strong> — '.e($ratingPlainInterp),
                        '&bull; <strong>'.e($pctMetricLabel).':</strong> '.($mape !== null ? number_format((float) $mape, 2).'%' : 'N/A').' '.$pctDesc,
                    ];
                    if ($wape !== null && $pctMetricLabel !== 'WAPE') {
                        $accuracyLines[] = '&bull; <strong>WAPE:</strong> '.number_format((float) $wape, 2).'% (total volume error)';
                    }
                    if ($maeVal !== null) {
                        $accuracyLines[] = '&bull; <strong>MAE:</strong> '.number_format($maeVal, 2).' '.e($unitShort).' (typical miss)';
                    }
                    if (isset($runMetrics['rmse'])) {
                        $accuracyLines[] = '&bull; <strong>RMSE:</strong> '.number_format((float) $runMetrics['rmse'], 2).' '.e($unitShort).' (penalizes larger misses)';
                    }
                    if (!empty($runMetrics['test_periods'])) {
                        $accuracyLines[] = '<span class="opacity-75">'.e(__('canetrack.forecasts.tested_on', ['count' => $runMetrics['test_periods'], 'units' => strtolower($periodUnit)])).' &middot; Lower % is better</span>';
                    }
                    $accuracyHoverHtml = implode('<br>', $accuracyLines);
                @endphp
                <div
                    class="ct-kpi-card py-3 h-100"
                    data-bs-toggle="tooltip"
                    data-bs-placement="top"
                    data-bs-html="true"
                    data-bs-custom-class="ct-tooltip-wide"
                    data-bs-title="{{ $accuracyHoverHtml }}"
                >
                    <div class="ct-kpi-label d-flex align-items-center justify-content-between gap-1">
                        <span>{{ __('canetrack.forecasts.kpi_accuracy') }}</span>
                        <button type="button" id="openMethodologyLink" class="btn btn-link p-0 text-muted text-decoration-none no-print" style="font-size: 0.72rem;" aria-label="{{ __('canetrack.forecasts.how_calculated') }}">
                            <i class="bi bi-question-circle"></i>
                        </button>
                    </div>
                    <div class="fw-bold fs-5 mt-1 {{ $ratingTextClass }}">{{ $rating }}</div>
                    <div class="text-muted mt-1 text-truncate" style="font-size: 0.78rem;">
                        @if($mape !== null)
                            {{ __('canetrack.forecasts.kpi_avg_error', ['pct' => number_format((float) $mape, 2).'%']) }}@if($maePretty) ({{ $maePretty }})@endif
                        @else
                            N/A
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Forecast Chart + Table (Left) & AI Farm Advisor Panel (Right) -->
        <div class="row g-3 mb-4 align-items-start">
            <div class="col-lg-8 d-flex flex-column gap-3">
                <div class="ct-card">
                    <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <i class="bi bi-graph-up text-primary-ct me-2"></i>
                            <span class="fw-semibold">{{ __('canetrack.forecasts.chart_title') }}</span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <div class="d-flex flex-wrap align-items-center gap-2 text-muted" style="font-size: 0.76rem;">
                                <span><span class="d-inline-block rounded-circle me-1" style="width:8px;height:8px;background:#1b4d3e;"></span>{{ __('canetrack.forecasts.legend_actual') }}</span>
                                <span><span class="d-inline-block rounded-circle me-1" style="width:8px;height:8px;background:#d97706;"></span>{{ __('canetrack.forecasts.legend_forecast') }}</span>
                                <span title="95% Confidence Interval"><span class="d-inline-block rounded-1 me-1" style="width:11px;height:8px;background:rgba(217,119,6,0.22);border:1px solid rgba(217,119,6,0.4);"></span>{{ __('canetrack.forecasts.legend_range') }}</span>
                            </div>
                            @if($showWindowToggle)
                                <div class="btn-group btn-group-sm no-print" role="group" aria-label="History window">
                                    <button type="button" class="btn btn-outline-secondary py-0 px-2 ct-window-btn active" style="font-size: 0.72rem;" data-window="all">{{ __('canetrack.forecasts.window_all') }}</button>
                                    @if($histCount > $windowMedium)
                                        <button type="button" class="btn btn-outline-secondary py-0 px-2 ct-window-btn" style="font-size: 0.72rem;" data-window="{{ $windowMedium }}">{{ __('canetrack.forecasts.window_last', ['count' => $windowMedium]) }}</button>
                                    @endif
                                    <button type="button" class="btn btn-outline-secondary py-0 px-2 ct-window-btn" style="font-size: 0.72rem;" data-window="{{ $windowShort }}">{{ __('canetrack.forecasts.window_last', ['count' => $windowShort]) }}</button>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="ct-forecast-chart-box">
                            <canvas id="sarimaForecastChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Forecast Breakdown Table (sits neatly directly under the Chart) -->
                <div class="ct-card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span><i class="bi bi-table text-primary-ct me-2"></i>{{ __('canetrack.forecasts.table_title') }} ({{ $activeRun->metricLabel() }})</span>
                        <div class="d-flex align-items-center gap-2 no-print">
                            <a href="{{ route('forecasts.csv', $activeRun) }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.76rem;">
                                <i class="bi bi-download me-1"></i>{{ __('canetrack.forecasts.export_csv') }}
                            </a>
                            <a href="{{ route('forecasts.print', $activeRun) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.76rem;">
                                <i class="bi bi-printer me-1"></i>{{ __('canetrack.forecasts.print_btn') }}
                            </a>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('canetrack.forecasts.col_period') }}</th>
                                    <th class="text-end">{{ __('canetrack.forecasts.col_predicted') }}</th>
                                    <th class="text-end">{{ __('canetrack.forecasts.col_trend') }}</th>
                                    <th class="text-end" title="95% Confidence Interval — lower expected bound">{{ __('canetrack.forecasts.col_low') }}</th>
                                    <th class="text-end" title="95% Confidence Interval — upper expected bound">{{ __('canetrack.forecasts.col_high') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $prevVal = $lastHistoricalVal; @endphp
                                @foreach($activeRun->forecast_series ?? [] as $point)
                                    @php
                                        $fcVal = (float) $point['forecast'];
                                        $isPeakRow = $peakPeriodCode !== null && $point['period'] === $peakPeriodCode;
                                        $pctDiff = ($prevVal !== null && $prevVal > 0)
                                            ? (($fcVal - $prevVal) / $prevVal) * 100
                                            : null;
                                        $prevVal = $fcVal;
                                    @endphp
                                    <tr class="{{ $isPeakRow ? 'ct-peak-row' : '' }}">
                                        <td class="fw-medium">
                                            {{ $fmtPeriod($point['period']) }}
                                            @if($isPeakRow)
                                                <span class="badge badge-soft-warning ms-1" style="font-size: 0.66rem;">
                                                    <i class="bi bi-star-fill me-1"></i>{{ __('canetrack.forecasts.peak_badge') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end fw-semibold text-primary-ct">{{ $fmtValue($fcVal) }}</td>
                                        <td class="text-end small text-nowrap">
                                            @if($pctDiff === null)
                                                <span class="text-muted">—</span>
                                            @elseif(abs($pctDiff) < 0.5)
                                                <span class="text-muted">0.0%</span>
                                            @elseif($pctDiff > 0)
                                                <span class="{{ $isExpense ? 'text-warning-emphasis' : 'text-success' }} fw-medium">
                                                    &uarr; +{{ number_format($pctDiff, 1) }}%
                                                </span>
                                            @else
                                                <span class="{{ $isExpense ? 'text-success' : 'text-danger' }} fw-medium">
                                                    &darr; {{ number_format($pctDiff, 1) }}%
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end text-muted">{{ $fmtValue((float) $point['lower']) }}</td>
                                        <td class="text-end text-muted">{{ $fmtValue((float) $point['upper']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light fw-semibold">
                                <tr>
                                    <td>{{ __('canetrack.forecasts.col_total') }} ({{ $activeRun->horizon }} {{ $periodUnit }})</td>
                                    <td class="text-end text-primary-ct">{{ $fmtValue($activeRun->projectedTotal()) }}</td>
                                    <td class="text-end text-muted">—</td>
                                    <td class="text-end text-muted">{{ $fmtValue((float) collect($activeRun->forecast_series ?? [])->sum('lower')) }}</td>
                                    <td class="text-end text-muted">{{ $fmtValue((float) collect($activeRun->forecast_series ?? [])->sum('upper')) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                @if($histCount >= 3 && !empty($activeRun->forecast_series))
                    <!-- Year-over-Year Seasonal Pattern Chart (fills left column & reinforces seasonal SARIMA) -->
                    <div class="ct-card">
                        <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <i class="bi bi-calendar3-range text-primary-ct me-2"></i>
                                <span class="fw-semibold">{{ __('canetrack.forecasts.seasonal_chart_title') }}</span>
                            </div>
                            <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.72rem;">
                                {{ $isQuarterly ? __('canetrack.forecasts.seasonal_sub_quarterly') : __('canetrack.forecasts.seasonal_sub_monthly') }}
                            </span>
                        </div>
                        <div class="card-body">
                            <p class="small text-muted mb-2" style="font-size: 0.78rem;">{{ __('canetrack.forecasts.seasonal_chart_desc') }}</p>
                            <div class="ct-seasonal-chart-box">
                                <canvas id="seasonalPatternChart"></canvas>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="col-lg-4">
                @php
                    $isGeminiRun = $activeRun->ai_provider === 'gemini';
                    $aiModelDisplay = $activeRun->ai_model ?: ($isGeminiRun ? config('services.gemini.model', 'gemini-3.5-flash-lite') : 'canetrack-offline-advisor');
                    $aiLatencyText = $activeRun->ai_latency_ms
                        ? number_format($activeRun->ai_latency_ms / 1000, 2).'s'
                        : null;
                    $aiTimestamp = ($activeRun->ai_generated_at ?? $activeRun->created_at)?->format('M d, Y h:i A');
                @endphp
                <div class="ct-card ct-ai-sticky d-flex flex-column">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-stars text-primary-ct"></i>
                            <span class="fw-semibold">{{ __('canetrack.forecasts.ai_title') }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <span id="aiProviderBadge" class="badge {{ $isGeminiRun ? 'bg-primary-soft' : 'badge-soft-info' }}">
                                {{ $isGeminiRun ? 'Gemini AI' : 'Offline Advisor' }}
                            </span>
                            <button
                                type="button"
                                id="regenerateAiBtn"
                                class="btn btn-sm btn-outline-secondary py-0 px-2 no-print"
                                style="font-size: 0.74rem;"
                                title="Call AI live to regenerate fresh recommendations in the current language"
                            >
                                <i class="bi bi-arrow-clockwise me-1"></i>{{ __('canetrack.forecasts.ai_regenerate') }}
                            </button>
                        </div>
                    </div>

                    <!-- Single-Line AI Metadata Bar -->
                    <div id="aiMetaBar" class="px-3 py-1 border-bottom d-flex align-items-center justify-content-between gap-2 text-muted" style="background: #f8faf9; font-size: 0.72rem;">
                        <span class="text-truncate" title="Model: {{ $aiModelDisplay }}">
                            <i class="bi {{ $isGeminiRun ? 'bi-lightning-charge text-primary-ct' : 'bi-cpu text-info' }} me-1"></i>
                            <span id="aiMetaLabel">
                                @if($isGeminiRun)
                                    Live AI response
                                @else
                                    Offline rule-based advisor
                                @endif
                            </span>
                        </span>
                        <span id="aiMetaTiming" class="text-nowrap">
                            @if($aiLatencyText)
                                {{ $aiLatencyText }} &middot;
                            @endif
                            {{ $aiTimestamp }}
                        </span>
                    </div>

                    <div class="card-body d-flex flex-column gap-3 flex-grow-1">
                        <!-- Inline AI Error Banner (replaces browser alert()) -->
                        <div id="aiRegenError" class="alert alert-warning d-none py-2 px-3 mb-0 small d-flex align-items-center justify-content-between gap-2" role="alert">
                            <span><i class="bi bi-exclamation-circle me-1"></i><span id="aiRegenErrorText">{{ __('canetrack.forecasts.ai_regen_error') }}</span></span>
                            <button type="button" id="aiRegenErrorClose" class="btn-close" style="font-size: 0.6rem;" aria-label="Close"></button>
                        </div>

                        <!-- Live Loading Shimmer -->
                        <div id="aiLoadingShimmer" class="d-none">
                            <div class="d-flex align-items-center gap-2 small text-primary-ct fw-medium mb-2">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                <span>Contacting Google Gemini AI...</span>
                            </div>
                            <div class="placeholder-glow p-3 rounded-3 bg-light border mb-2">
                                <span class="placeholder col-12 mb-1"></span>
                                <span class="placeholder col-10 mb-1"></span>
                                <span class="placeholder col-7"></span>
                            </div>
                            <div class="placeholder-glow p-2 rounded-3 border bg-white mb-2">
                                <span class="placeholder col-6 mb-1"></span>
                                <span class="placeholder col-11"></span>
                            </div>
                            <div class="placeholder-glow p-2 rounded-3 border bg-white">
                                <span class="placeholder col-5 mb-1"></span>
                                <span class="placeholder col-10"></span>
                            </div>
                        </div>

                        <!-- AI Summary & Recommendations Content -->
                        <div id="aiContentWrap" class="d-flex flex-column gap-3">
                            <div>
                                <div class="text-uppercase fw-semibold text-muted mb-1" style="font-size: 0.7rem; letter-spacing: 0.05em;">{{ __('canetrack.forecasts.ai_summary') }}</div>
                                <div id="aiSummaryText" class="p-3 rounded-3 bg-light border small lh-base" style="white-space: pre-line;" data-fresh="{{ session('fresh_ai') ? '1' : '0' }}">{{ $activeRun->ai_summary }}</div>
                            </div>

                            <div class="d-flex flex-column gap-2">
                                <div class="text-uppercase fw-semibold text-muted" style="font-size: 0.7rem; letter-spacing: 0.05em;">{{ __('canetrack.forecasts.ai_actions') }}</div>
                                <div id="aiRecommendationsList" class="d-flex flex-column gap-2">
                                    @foreach($activeRun->ai_recommendations ?? [] as $rec)
                                        @php
                                            $prio = $rec['priority'] ?? 'medium';
                                            [$prioBadge, $prioLabel] = match ($prio) {
                                                'high' => ['badge-soft-danger', __('canetrack.forecasts.priority_high')],
                                                'medium' => ['badge-soft-warning', __('canetrack.forecasts.priority_medium')],
                                                default => ['badge-soft-info', __('canetrack.forecasts.priority_advisory')],
                                            };
                                        @endphp
                                        <div class="rounded-3 border bg-white p-2">
                                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                <strong class="small">{{ $rec['title'] ?? 'Recommendation' }}</strong>
                                                <span class="badge {{ $prioBadge }} flex-shrink-0" style="font-size: 0.68rem;">{{ $prioLabel }}</span>
                                            </div>
                                            @if(!empty($rec['action_window']))
                                                <div class="mb-1">
                                                    <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.68rem;">
                                                        <i class="bi bi-calendar-event me-1"></i>{{ $rec['action_window'] }}
                                                    </span>
                                                </div>
                                            @endif
                                            <p class="small text-muted mb-0">{{ $rec['detail'] ?? '' }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Interactive "Ask AI About This Forecast" Widget (Context-Aware + Mini Thread) -->
                        <div class="border-top pt-3 mt-1 no-print">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-uppercase fw-semibold text-muted" style="font-size: 0.7rem; letter-spacing: 0.05em;">
                                    <i class="bi bi-chat-dots text-primary-ct me-1"></i>{{ __('canetrack.forecasts.ai_ask_title') }}
                                </span>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" id="askAiClearBtn" class="btn btn-link p-0 text-muted text-decoration-none d-none" style="font-size: 0.7rem;">
                                        {{ __('canetrack.forecasts.ai_clear_chat') }}
                                    </button>
                                    <span class="text-muted" style="font-size: 0.68rem;">{{ __('canetrack.forecasts.ai_ask_live') }}</span>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-1 mb-2">
                                <button type="button" class="btn btn-outline-primary py-1 px-2 ai-starter-q" style="font-size: 0.74rem;" data-question="{{ app()->getLocale() === 'hil' ? 'Ipaathag pa gid ini nga forecast summary sing mas detalyado sa simple nga tinaga—lakip ang peak nga bulan, hinay nga bulan, ginalauman nga sakop, kag praktikal nga tikang.' : 'Explain this forecast summary in more detail using simple everyday language, covering peak months, slow months, expected ranges, and practical next steps.' }}">
                                    <i class="bi bi-text-paragraph me-1"></i>{{ __('canetrack.forecasts.ai_q_expound') }}
                                </button>
                                @if($isExpense)
                                    <button type="button" class="btn btn-outline-secondary py-1 px-2 ai-starter-q" style="font-size: 0.74rem;" data-question="{{ app()->getLocale() === 'hil' ? 'Diin nga tiyempo ang may pinakadaku nga kinahanglanon nga badyet kag paano kami maghanda?' : 'Which upcoming period needs the largest budget and how should we prepare?' }}">
                                        {{ __('canetrack.forecasts.ai_q_budget_peak') }}
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary py-1 px-2 ai-starter-q" style="font-size: 0.74rem;" data-question="{{ app()->getLocale() === 'hil' ? 'Ipaathag sa simple nga tinaga kon daw ano katukma ini nga forecast.' : 'Explain this forecast accuracy score in simple words.' }}">
                                        {{ __('canetrack.forecasts.ai_q_accuracy') }}
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary py-1 px-2 ai-starter-q" style="font-size: 0.74rem;" data-question="{{ app()->getLocale() === 'hil' ? 'Ano ang praktikal nga paagi agud makontrol ang gasto sa abono kag obra base sini nga forecast?' : 'What practical steps can help control fertilizer and labor expenses based on this forecast?' }}">
                                        {{ __('canetrack.forecasts.ai_q_budget_tips') }}
                                    </button>
                                @else
                                    <button type="button" class="btn btn-outline-secondary py-1 px-2 ai-starter-q" style="font-size: 0.74rem;" data-question="{{ app()->getLocale() === 'hil' ? 'Paano kami maghanda para sa pinakadaku nga tiyempo sang ani?' : 'How should we prepare for the projected peak period?' }}">
                                        {{ __('canetrack.forecasts.ai_q_peak') }}
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary py-1 px-2 ai-starter-q" style="font-size: 0.74rem;" data-question="{{ app()->getLocale() === 'hil' ? 'Ipaathag sa simple nga tinaga kon daw ano katukma ini nga forecast.' : 'Explain this forecast accuracy score in simple words.' }}">
                                        {{ __('canetrack.forecasts.ai_q_accuracy') }}
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary py-1 px-2 ai-starter-q" style="font-size: 0.74rem;" data-question="{{ app()->getLocale() === 'hil' ? 'Base sini nga forecast, mas maayo bala nga ipadayon ang suli (ratoon) ukon magtanom liwat?' : 'Based on this forecast, should we maintain ratoon cane or plan replanting?' }}">
                                        {{ __('canetrack.forecasts.ai_q_ratoon') }}
                                    </button>
                                @endif
                            </div>

                            <form id="askAiForm" class="input-group input-group-sm">
                                <input
                                    type="text"
                                    id="askAiInput"
                                    class="form-control"
                                    maxlength="300"
                                    placeholder="{{ __('canetrack.forecasts.ai_ask_placeholder') }}"
                                    autocomplete="off"
                                    required
                                >
                                <button type="submit" id="askAiSubmitBtn" class="btn btn-primary px-3">
                                    <i class="bi bi-send-fill"></i>
                                </button>
                            </form>

                            <div id="askAiThread" class="ct-ai-thread d-none mt-2 d-flex flex-column gap-2"></div>
                        </div>

                        <div class="border-top pt-2 mt-auto text-muted" style="font-size: 0.74rem;">
                            <i class="bi bi-info-circle me-1"></i>
                            {{ __('canetrack.forecasts.ai_scope_note') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="ct-card mb-4">
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-graph-up-arrow fs-1 d-block mb-2 text-primary-ct opacity-75"></i>
                <h2 class="h5 fw-bold text-dark">{{ __('canetrack.forecasts.empty_title') }}</h2>
                <p class="small mb-0 mx-auto" style="max-width: 560px;">
                    {{ __('canetrack.forecasts.empty_desc') }}
                </p>
            </div>
        </div>
    @endif

    <!-- Saved Forecast History -->
    @if($recentRuns->isNotEmpty())
        <div class="ct-card mb-4 no-print">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history text-primary-ct me-2"></i>{{ __('canetrack.forecasts.history_title') }}</span>
                <span class="small text-muted">Last {{ $recentRuns->count() }} runs</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('canetrack.forecasts.col_generated') }}</th>
                            <th>{{ __('canetrack.forecasts.col_target_scope') }}</th>
                            <th class="text-end">{{ __('canetrack.forecasts.col_projected_total') }}</th>
                            <th class="text-end">{{ __('canetrack.forecasts.col_error') }}</th>
                            <th>{{ __('canetrack.forecasts.col_ai_engine') }}</th>
                            <th class="text-end">{{ __('canetrack.forecasts.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentRuns as $run)
                            @php
                                $runIsExpense = $run->target_metric === \App\Models\ForecastRun::METRIC_EXPENSES_PHP;
                                $runTotalLabel = $runIsExpense
                                    ? 'PHP '.number_format($run->projectedTotal(), 2)
                                    : number_format($run->projectedTotal(), 2).' MT';
                            @endphp
                            <tr class="{{ $activeRun && $activeRun->id === $run->id ? 'table-active' : '' }}">
                                <td class="small text-nowrap">{{ $run->created_at->format('M d, Y h:i A') }}</td>
                                <td class="small">
                                    <div class="fw-medium d-flex align-items-center gap-1">
                                        <span>{{ $run->metricLabel() }}</span>
                                        @if($run->data_source === \App\Models\ForecastRun::SOURCE_PSA_BENCHMARK)
                                            <span class="badge badge-soft-success" style="font-size: 0.65rem;">PSA Real Data</span>
                                        @endif
                                    </div>
                                    <div class="text-muted">{{ $run->source_label }} &middot; {{ ucfirst($run->frequency) }} ({{ $run->horizon }} {{ $run->frequency === \App\Models\ForecastRun::FREQ_QUARTERLY ? 'quarters' : 'months' }})</div>
                                </td>
                                <td class="small text-end fw-semibold text-primary-ct text-nowrap">{{ $runTotalLabel }}</td>
                                <td class="small text-end">
                                    {{ isset($run->metrics['mape']) && $run->metrics['mape'] !== null ? number_format((float) $run->metrics['mape'], 2).'%' : 'N/A' }}
                                </td>
                                <td class="small">
                                    @if($run->ai_provider === 'gemini')
                                        <span class="badge bg-primary-soft">Gemini AI</span>
                                    @else
                                        <span class="badge badge-soft-info">Offline Advisor</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('forecasts.show', $run) }}" class="btn btn-sm btn-outline-primary">{{ __('canetrack.forecasts.view_btn') }}</a>
                                    <a href="{{ route('forecasts.print', $run) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" title="{{ __('canetrack.forecasts.print_btn') }}">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                    @if(auth()->user()->isAdmin())
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            data-delete-url="{{ route('forecasts.destroy', $run) }}"
                                            data-delete-label="Forecast #{{ $run->id }} ({{ $run->source_label }})"
                                        >
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Collapsible Methodology & Metric Guide (For Academic Review / Defense) -->
    <div class="ct-card" id="methodologyCard">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-book text-primary-ct me-2"></i>{{ __('canetrack.forecasts.guide_title') }}</span>
            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#methodologyGuide" aria-expanded="false" aria-controls="methodologyGuide">
                {{ __('canetrack.forecasts.guide_toggle') }}
            </button>
        </div>
        <div class="collapse" id="methodologyGuide">
            <div class="card-body small text-muted">
                @if($activeRun)
                    @php
                        $guideMetrics = $activeRun->metrics ?? [];
                        $guideUnit = $activeRun->unitShort();
                        $guideQuarterly = $activeRun->frequency === \App\Models\ForecastRun::FREQ_QUARTERLY;
                        $guidePeriodWord = $guideQuarterly ? 'quarters' : 'months';
                    @endphp
                    <div class="p-3 mb-3 rounded-3 border bg-light">
                        <div class="fw-semibold text-dark mb-2">
                            <i class="bi bi-cpu text-primary-ct me-1"></i>Active Forecast Technical Details (Run #{{ $activeRun->id }})
                        </div>
                        <div class="row g-2" style="font-size: 0.78rem;">
                            <div class="col-6 col-md-3">
                                <span class="text-muted d-block">Fitted Order &amp; Cycle</span>
                                <strong class="text-dark">{{ $activeRun->model_used }}</strong>
                                @if($activeRun->is_fallback)
                                    (Non-seasonal)
                                @else
                                    (<em>s</em> = {{ $guideQuarterly ? '4' : '12' }})
                                @endif
                            </div>
                            <div class="col-6 col-md-3">
                                <span class="text-muted d-block">Training &amp; Holdout</span>
                                <strong class="text-dark">{{ $activeRun->historical_count }} {{ $guidePeriodWord }}</strong>
                                @if(!empty($guideMetrics['test_periods']))
                                    (tested on last {{ $guideMetrics['test_periods'] }})
                                @endif
                            </div>
                            <div class="col-6 col-md-3">
                                @php $guidePctLabel = (string) ($guideMetrics['pct_metric_label'] ?? 'MAPE'); @endphp
                                <span class="text-muted d-block">Percentage Error ({{ __('canetrack.forecasts.lower_is_better') }})</span>
                                {{ $guidePctLabel }}: <strong class="text-dark">{{ isset($guideMetrics['mape']) && $guideMetrics['mape'] !== null ? number_format((float) $guideMetrics['mape'], 2).'%' : 'N/A' }}</strong>
                                @if(isset($guideMetrics['wape']) && $guideMetrics['wape'] !== null && $guidePctLabel !== 'WAPE')
                                    &middot; WAPE: <strong class="text-dark">{{ number_format((float) $guideMetrics['wape'], 2) }}%</strong>
                                @endif
                            </div>
                            <div class="col-6 col-md-3">
                                <span class="text-muted d-block">Unit Error (MAE / RMSE / AIC)</span>
                                <strong class="text-dark">{{ isset($guideMetrics['mae']) ? number_format((float) $guideMetrics['mae'], 2) : '—' }}</strong>
                                / <strong class="text-dark">{{ isset($guideMetrics['rmse']) ? number_format((float) $guideMetrics['rmse'], 2) : '—' }}</strong> {{ $guideUnit }}
                                @if(isset($guideMetrics['aic']) && $guideMetrics['aic'] !== null)
                                    &middot; AIC: {{ number_format((float) $guideMetrics['aic'], 1) }}
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="fw-semibold text-dark mb-1">What is SARIMA(p,d,q)(P,D,Q,s)?</div>
                        <p class="mb-0">
                            <strong>Seasonal Autoregressive Integrated Moving Average</strong> models both short-term trends (<em>p, d, q</em>) and repeating yearly sugarcane milling cycles (<em>P, D, Q</em> with seasonal period <em>s = 12</em> for monthly or <em>s = 4</em> for quarterly). The best model order is selected automatically using lowest out-of-sample RMSE.
                        </p>
                    </div>
                    <div class="col-md-4">
                        <div class="fw-semibold text-dark mb-1">How Accuracy Is Measured (Backtesting)</div>
                        <ul class="mb-0 ps-3">
                            <li><strong>MAPE / WAPE</strong> (Mean / Weighted Absolute Percentage Error): Average % error on held-out test periods (&lt;10% High, 10–20% Good, 20–50% Reasonable). WAPE is automatically used when off-season periods approach zero.</li>
                            <li><strong>MAE</strong> (Mean Absolute Error): Average error in original units (MT or PHP).</li>
                            <li><strong>RMSE</strong> (Root Mean Square Error): Penalizes larger forecast errors more heavily.</li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <div class="fw-semibold text-dark mb-1">Decision-Support Purpose &amp; Scope</div>
                        <p class="mb-0">
                            CaneTrack's SARIMA + AI layer helps farmers and managers plan <strong>working capital budgets</strong>, schedule <strong>hauling &amp; <em>tapas-karga</em> labor</strong> before peak periods, and evaluate whether projected yields justify another <strong>ratoon cycle, replanting, or resting a plot</strong>. External variables (mill sugar prices, sucrose yield, extreme weather) are outside the model's scope.
                        </p>
                    </div>
                </div>
                <div class="border-top mt-3 pt-2" style="font-size: 0.76rem;">
                    <strong class="text-dark">References:</strong>
                    Philippine Statistics Authority (PSA OpenSTAT), <em>Major Crops: Volume of Production — Sugarcane for Centrifugal Sugar, Region VI (2015–2023)</em> &middot;
                    Lewis, C. D. (1982), <em>Industrial and Business Forecasting Methods</em> (MAPE Accuracy Scale) &middot;
                    Hyndman, R. J. &amp; Athanasopoulos, G., <em>Forecasting: Principles and Practice</em> (SARIMA &amp; Out-of-Sample RMSE Evaluation).
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('forecastForm');
    const submitBtn = document.getElementById('generateForecastBtn');
    const scopeSelect = document.getElementById('scope');
    const metricSelect = document.getElementById('target_metric');
    const frequencySelect = document.getElementById('frequency');
    const metricLockedInput = document.getElementById('target_metric_locked');
    const frequencyLockedInput = document.getElementById('frequency_locked');
    const metricLockBadge = document.getElementById('metricLockBadge');
    const freqLockBadge = document.getElementById('freqLockBadge');
    const horizonSelect = document.getElementById('horizon');
    const scopeHelpNote = document.getElementById('scopeHelpNote');
    const psaCode = @json(\App\Models\PsaSugarcaneBenchmark::DATASET_REGION_VI);
    const isHil = @json(app()->getLocale() === 'hil');
    const generatingLabel = @json(__('canetrack.forecasts.generating_btn'));
    const regenerateLabel = @json(__('canetrack.forecasts.ai_regenerate'));
    const forecastZoneLabel = @json(__('canetrack.forecasts.forecast_zone_label'));
    const youAskedLabel = @json(__('canetrack.forecasts.ai_you_asked'));
    const priorityLabels = {
        high: @json(__('canetrack.forecasts.priority_high')),
        medium: @json(__('canetrack.forecasts.priority_medium')),
        info: @json(__('canetrack.forecasts.priority_advisory')),
    };

    const monthlyLabels = isHil ? {
        3: 'Masunod nga 3 ka Bulan',
        4: 'Masunod nga 4 ka Bulan',
        6: 'Masunod nga 6 ka Bulan (½ Tuig)',
        8: 'Masunod nga 8 ka Bulan',
        12: 'Masunod nga 12 ka Bulan (1 Tuig)',
    } : {
        3: 'Next 3 Months',
        4: 'Next 4 Months',
        6: 'Next 6 Months (½ Year)',
        8: 'Next 8 Months',
        12: 'Next 12 Months (1 Year)',
    };

    const quarterlyLabels = isHil ? {
        3: 'Masunod nga 3 ka Kwarter',
        4: 'Masunod nga 4 ka Kwarter (1 Tuig)',
        6: 'Masunod nga 6 ka Kwarter (1.5 Tuig)',
        8: 'Masunod nga 8 ka Kwarter (2 Tuig)',
        12: 'Masunod nga 12 ka Kwarter (3 Tuig)',
    } : {
        3: 'Next 3 Quarters',
        4: 'Next 4 Quarters (1 Year)',
        6: 'Next 6 Quarters (1.5 Years)',
        8: 'Next 8 Quarters (2 Years)',
        12: 'Next 12 Quarters (3 Years)',
    };

    const syncHorizonLabels = () => {
        if (!horizonSelect) {
            return;
        }
        const labels = frequencySelect?.value === 'quarterly' ? quarterlyLabels : monthlyLabels;
        Array.from(horizonSelect.options).forEach((opt) => {
            const h = Number(opt.value);
            if (labels[h]) {
                opt.textContent = labels[h];
            }
        });
    };

    const syncScopeBehavior = () => {
        const isPsa = scopeSelect?.value === psaCode;
        if (isPsa) {
            if (metricSelect) {
                metricSelect.value = 'harvest_mt';
                metricSelect.disabled = true;
            }
            if (frequencySelect) {
                frequencySelect.value = 'quarterly';
                frequencySelect.disabled = true;
            }
            if (metricLockedInput) {
                metricLockedInput.disabled = false;
            }
            if (frequencyLockedInput) {
                frequencyLockedInput.disabled = false;
            }
            metricLockBadge?.classList.remove('d-none');
            freqLockBadge?.classList.remove('d-none');
            scopeHelpNote?.classList.remove('d-none');
        } else {
            if (metricSelect) {
                metricSelect.disabled = false;
            }
            if (frequencySelect) {
                frequencySelect.disabled = false;
            }
            if (metricLockedInput) {
                metricLockedInput.disabled = true;
            }
            if (frequencyLockedInput) {
                frequencyLockedInput.disabled = true;
            }
            metricLockBadge?.classList.add('d-none');
            freqLockBadge?.classList.add('d-none');
            scopeHelpNote?.classList.add('d-none');
        }
        syncHorizonLabels();
    };

    scopeSelect?.addEventListener('change', syncScopeBehavior);
    frequencySelect?.addEventListener('change', syncHorizonLabels);
    syncScopeBehavior();

    form?.addEventListener('submit', () => {
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>${generatingLabel}`;
        }
    });

    @if($activeRun)
    if (window.bootstrap?.Tooltip) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
            new window.bootstrap.Tooltip(el);
        });
    }

    const openMethodologyLink = document.getElementById('openMethodologyLink');
    const methodologyGuideEl = document.getElementById('methodologyGuide');
    const methodologyCardEl = document.getElementById('methodologyCard');
    openMethodologyLink?.addEventListener('click', () => {
        if (methodologyGuideEl && !methodologyGuideEl.classList.contains('show')) {
            if (window.bootstrap?.Collapse) {
                window.bootstrap.Collapse.getOrCreateInstance(methodologyGuideEl).show();
            } else {
                methodologyGuideEl.classList.add('show');
            }
        }
        methodologyCardEl?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    if (window.Chart) {
        const canvas = document.getElementById('sarimaForecastChart');
        const allHistorical = @json($activeRun->historical_series ?? []);
        const forecast = @json($activeRun->forecast_series ?? []);
        const isExpense = @json($activeRun->target_metric === \App\Models\ForecastRun::METRIC_EXPENSES_PHP);
        const isQuarterly = @json($activeRun->frequency === \App\Models\ForecastRun::FREQ_QUARTERLY);
        const yAxisLabel = isExpense ? 'Production Expenses (PHP)' : 'Harvest Yield (Metric Tons)';
        const xAxisLabel = isQuarterly ? 'Time Period (Quarter)' : 'Time Period (Month)';

        const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const quarterMonths = { 1: 'Jan–Mar', 2: 'Apr–Jun', 3: 'Jul–Sep', 4: 'Oct–Dec' };

        const formatTooltipPeriod = (raw) => {
            const qMatch = /^(\d{4})-Q([1-4])$/.exec(raw);
            if (qMatch) {
                return `Q${qMatch[2]} ${qMatch[1]} (${quarterMonths[Number(qMatch[2])]})`;
            }
            const mMatch = /^(\d{4})-(\d{2})$/.exec(raw);
            if (mMatch) {
                return `${monthNames[Number(mMatch[2]) - 1] || mMatch[2]} ${mMatch[1]}`;
            }
            return raw;
        };

        const clickAskHint = @json(__('canetrack.forecasts.chart_click_ask_hint'));

        const triggerAskAiForPeriod = (rawPeriod) => {
            if (!rawPeriod || askInFlight) {
                return;
            }
            const label = formatTooltipPeriod(String(rawPeriod));
            const question = isHil
                ? `Ipaathag ang forecast para sa ${label} kag paano kami maghanda para diri.`
                : `Explain the forecast for ${label} and how we should prepare for it.`;
            const inputEl = document.getElementById('askAiInput');
            const formEl = document.getElementById('askAiForm');
            if (inputEl) {
                inputEl.value = question;
                formEl?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                inputEl.focus({ preventScroll: true });
                inputEl.select();
                inputEl.classList.add('border-success', 'shadow-sm');
                setTimeout(() => {
                    inputEl.classList.remove('border-success', 'shadow-sm');
                }, 1200);
            }
        };

        const tooltipLabels = isExpense
            ? ['Past Actual', 'Expected Spend', 'High Estimate', 'Low Estimate']
            : ['Past Actual', 'Expected Harvest', 'High Estimate', 'Low Estimate'];

        const buildSeriesSlices = (windowVal) => {
            const hist = windowVal === 'all'
                ? allHistorical
                : allHistorical.slice(-Number(windowVal));
            const histLen = hist.length;
            const lastActual = histLen > 0 ? Number(hist[histLen - 1].value) : null;

            return {
                histLen,
                labels: [...hist.map((p) => p.period), ...forecast.map((p) => p.period)],
                actualData: [...hist.map((p) => Number(p.value)), ...forecast.map(() => null)],
                forecastData: [...hist.map((_, i) => (i === histLen - 1 ? lastActual : null)), ...forecast.map((p) => Number(p.forecast))],
                upperData: [...hist.map((_, i) => (i === histLen - 1 ? lastActual : null)), ...forecast.map((p) => Number(p.upper))],
                lowerData: [...hist.map((_, i) => (i === histLen - 1 ? lastActual : null)), ...forecast.map((p) => Number(p.lower))],
            };
        };

        let currentSlice = buildSeriesSlices('all');

        // Custom Chart.js plugin: draws subtle shaded Forecast Zone + dashed boundary divider
        const forecastZonePlugin = {
            id: 'forecastZoneDivider',
            beforeDatasetsDraw(chart) {
                const splitIdx = currentSlice.histLen - 1;
                if (splitIdx < 0 || !forecast.length) {
                    return;
                }
                const { ctx, chartArea, scales } = chart;
                if (!chartArea || !scales?.x) {
                    return;
                }
                const xStart = scales.x.getPixelForValue(splitIdx);
                const xEnd = chartArea.right;
                if (!Number.isFinite(xStart) || xEnd <= xStart) {
                    return;
                }

                ctx.save();
                ctx.fillStyle = 'rgba(217, 119, 6, 0.05)';
                ctx.fillRect(xStart, chartArea.top, xEnd - xStart, chartArea.bottom - chartArea.top);

                ctx.strokeStyle = 'rgba(217, 119, 6, 0.55)';
                ctx.lineWidth = 1.25;
                ctx.setLineDash([4, 4]);
                ctx.beginPath();
                ctx.moveTo(xStart, chartArea.top);
                ctx.lineTo(xStart, chartArea.bottom);
                ctx.stroke();

                ctx.setLineDash([]);
                ctx.font = '600 10px system-ui, -apple-system, sans-serif';
                ctx.fillStyle = '#b45309';
                ctx.textAlign = 'left';
                ctx.fillText(forecastZoneLabel.toUpperCase(), Math.min(xStart + 6, xEnd - 62), chartArea.top + 14);
                ctx.restore();
            },
        };

        if (canvas && currentSlice.labels.length > 0) {
            const sarimaChart = new window.Chart(canvas, {
                type: 'line',
                plugins: [forecastZonePlugin],
                data: {
                    labels: currentSlice.labels,
                    datasets: [
                        {
                            label: @json(__('canetrack.forecasts.legend_actual')),
                            data: currentSlice.actualData,
                            borderColor: '#1b4d3e',
                            backgroundColor: 'rgba(27, 77, 62, 0.08)',
                            borderWidth: 2.5,
                            pointRadius: 2.5,
                            tension: 0.25,
                            fill: false,
                        },
                        {
                            label: @json(__('canetrack.forecasts.legend_forecast')),
                            data: currentSlice.forecastData,
                            borderColor: '#d97706',
                            backgroundColor: '#d97706',
                            borderWidth: 2.5,
                            borderDash: [6, 4],
                            pointRadius: 3.5,
                            tension: 0.25,
                            fill: false,
                        },
                        {
                            label: @json(__('canetrack.forecasts.col_high')).concat(' (95% CI)'),
                            data: currentSlice.upperData,
                            borderColor: 'rgba(217, 119, 6, 0.28)',
                            backgroundColor: 'rgba(217, 119, 6, 0.14)',
                            borderWidth: 1,
                            pointRadius: 0,
                            tension: 0.25,
                            fill: '+1',
                        },
                        {
                            label: @json(__('canetrack.forecasts.col_low')).concat(' (95% CI)'),
                            data: currentSlice.lowerData,
                            borderColor: 'rgba(217, 119, 6, 0.28)',
                            backgroundColor: 'rgba(217, 119, 6, 0.14)',
                            borderWidth: 1,
                            pointRadius: 0,
                            tension: 0.25,
                            fill: false,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    onHover: (event, elements) => {
                        const idx = elements[0]?.index;
                        canvas.style.cursor = (idx !== undefined && idx >= currentSlice.histLen) ? 'pointer' : 'default';
                    },
                    onClick: (event, elements) => {
                        const idx = elements[0]?.index;
                        if (idx === undefined || idx < currentSlice.histLen) {
                            return;
                        }
                        const rawPeriod = currentSlice.labels[idx];
                        if (rawPeriod) {
                            triggerAskAiForPeriod(rawPeriod);
                        }
                    },
                    plugins: {
                        legend: {
                            display: false,
                        },
                        tooltip: {
                            callbacks: {
                                title: (items) => (items.length ? formatTooltipPeriod(items[0].label) : ''),
                                label: (ctx) => {
                                    if (ctx.parsed.y === null || ctx.parsed.y === undefined) {
                                        return null;
                                    }
                                    // Avoid duplicate transition point on the last actual period
                                    if (ctx.dataIndex === currentSlice.histLen - 1 && ctx.datasetIndex > 0) {
                                        return null;
                                    }
                                    const val = Number(ctx.parsed.y).toLocaleString('en-PH', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2,
                                    });
                                    const name = tooltipLabels[ctx.datasetIndex] || ctx.dataset.label;
                                    return isExpense
                                        ? `${name}: PHP ${val}`
                                        : `${name}: ${val} MT`;
                                },
                                footer: (items) => {
                                    const hasForecast = items.some((i) => i.datasetIndex === 1 && i.dataIndex >= currentSlice.histLen);
                                    if (!hasForecast) {
                                        return '';
                                    }
                                    return [
                                        'Actual result is expected to fall between the Low and High estimates.',
                                        clickAskHint,
                                    ];
                                },
                            },
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: { display: true, text: yAxisLabel, font: { weight: '600' } },
                        },
                        x: {
                            title: { display: true, text: xAxisLabel, font: { weight: '600' } },
                            ticks: { maxRotation: 45, autoSkip: true, maxTicksLimit: 18 },
                        },
                    },
                },
            });

            document.querySelectorAll('.ct-window-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.ct-window-btn').forEach((b) => b.classList.remove('active'));
                    btn.classList.add('active');
                    currentSlice = buildSeriesSlices(btn.getAttribute('data-window') || 'all');
                    sarimaChart.data.labels = currentSlice.labels;
                    sarimaChart.data.datasets[0].data = currentSlice.actualData;
                    sarimaChart.data.datasets[1].data = currentSlice.forecastData;
                    sarimaChart.data.datasets[2].data = currentSlice.upperData;
                    sarimaChart.data.datasets[3].data = currentSlice.lowerData;
                    sarimaChart.update();
                });
            });
        }

        const seasonalCanvas = document.getElementById('seasonalPatternChart');
        if (seasonalCanvas && allHistorical.length > 0 && forecast.length > 0) {
            const slotLabels = isQuarterly
                ? ['Q1 (Jan–Mar)', 'Q2 (Apr–Jun)', 'Q3 (Jul–Sep)', 'Q4 (Oct–Dec)']
                : monthNames;
            const slotCount = slotLabels.length;

            const parsePeriodSlot = (raw) => {
                if (isQuarterly) {
                    const m = /^(\d{4})-Q([1-4])$/.exec(String(raw || ''));
                    return m ? { year: m[1], slot: Number(m[2]) - 1 } : null;
                }
                const m = /^(\d{4})-(\d{2})$/.exec(String(raw || ''));
                if (!m) {
                    return null;
                }
                const slot = Number(m[2]) - 1;
                return slot >= 0 && slot < 12 ? { year: m[1], slot } : null;
            };

            const fmtSeasonalVal = (num) => {
                const formatted = Number(num).toLocaleString('en-PH', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                });
                return isExpense ? `PHP ${formatted}` : `${formatted} MT`;
            };

            const shortSlotLabel = (slot, yr) => (isQuarterly ? `Q${slot + 1} ${yr}` : `${monthNames[slot]} ${yr}`);

            const histSlotEntries = Array.from({ length: slotCount }, () => []);
            const histYearsSet = new Set();
            allHistorical.forEach((pt) => {
                const parsed = parsePeriodSlot(pt.period);
                if (!parsed) {
                    return;
                }
                histYearsSet.add(parsed.year);
                histSlotEntries[parsed.slot].push({
                    year: parsed.year,
                    period: pt.period,
                    value: Number(pt.value),
                });
            });

            histSlotEntries.forEach((entries) => entries.sort((a, b) => a.year.localeCompare(b.year)));

            const histAvgData = histSlotEntries.map((entries) => {
                if (!entries.length) {
                    return null;
                }
                const sum = entries.reduce((acc, item) => acc + item.value, 0);
                return Number((sum / entries.length).toFixed(2));
            });

            const histLatestEntry = histSlotEntries.map((entries) => (entries.length ? entries[entries.length - 1] : null));

            const sortedHistYears = Array.from(histYearsSet).sort();
            const histYearRange = sortedHistYears.length > 1
                ? `${sortedHistYears[0]}–${sortedHistYears[sortedHistYears.length - 1]}`
                : (sortedHistYears[0] || '');

            const fcSlotEntries = Array.from({ length: slotCount }, () => []);
            forecast.forEach((pt) => {
                const parsed = parsePeriodSlot(pt.period);
                if (!parsed) {
                    return;
                }
                fcSlotEntries[parsed.slot].push({
                    year: parsed.year,
                    period: pt.period,
                    value: Number(pt.forecast),
                });
            });

            const fcNextData = fcSlotEntries.map((entries) => (entries.length ? entries[0].value : null));

            new window.Chart(seasonalCanvas, {
                type: 'bar',
                data: {
                    labels: slotLabels,
                    datasets: [
                        {
                            label: histYearRange ? `Past Average (${histYearRange})` : 'Past Average',
                            data: histAvgData,
                            backgroundColor: 'rgba(27, 77, 62, 0.85)',
                            hoverBackgroundColor: '#1b4d3e',
                            borderColor: '#1b4d3e',
                            borderWidth: 1,
                            borderRadius: 6,
                            skipNull: true,
                            categoryPercentage: isQuarterly ? 0.44 : 0.72,
                            barPercentage: 0.88,
                            maxBarThickness: isQuarterly ? 44 : 20,
                        },
                        {
                            label: 'Upcoming Forecast',
                            data: fcNextData,
                            backgroundColor: 'rgba(217, 119, 6, 0.90)',
                            hoverBackgroundColor: '#b45309',
                            borderColor: '#d97706',
                            borderWidth: 1,
                            borderRadius: 6,
                            skipNull: true,
                            categoryPercentage: isQuarterly ? 0.44 : 0.72,
                            barPercentage: 0.88,
                            maxBarThickness: isQuarterly ? 44 : 20,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    onHover: (event, elements) => {
                        const slot = elements[0]?.index;
                        seasonalCanvas.style.cursor = (slot !== undefined && fcSlotEntries[slot]?.length) ? 'pointer' : 'default';
                    },
                    onClick: (event, elements) => {
                        const slot = elements[0]?.index;
                        const firstFc = slot !== undefined ? fcSlotEntries[slot]?.[0] : null;
                        if (firstFc?.period) {
                            triggerAskAiForPeriod(firstFc.period);
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                boxWidth: 10,
                                font: { size: 11 },
                            },
                        },
                        tooltip: {
                            enabled: true,
                            mode: 'index',
                            intersect: false,
                            position: 'nearest',
                            filter: (item) => item.parsed && item.parsed.y !== null && item.parsed.y !== undefined,
                            callbacks: {
                                label: (ctx) => {
                                    const valStr = fmtSeasonalVal(ctx.parsed.y);
                                    if (ctx.datasetIndex === 1) {
                                        const firstFc = fcSlotEntries[ctx.dataIndex]?.[0];
                                        const fcPeriodTag = firstFc ? ` (${shortSlotLabel(ctx.dataIndex, firstFc.year)})` : '';
                                        return `Upcoming Forecast${fcPeriodTag}: ${valStr}`;
                                    }
                                    return `${ctx.dataset.label}: ${valStr}`;
                                },
                                afterBody: (items) => {
                                    if (!items.length) {
                                        return [];
                                    }
                                    const slot = items[0].dataIndex;
                                    const lines = [];
                                    const avgVal = histAvgData[slot];
                                    const fcVal = fcNextData[slot];

                                    if (avgVal !== null && avgVal > 0 && fcVal !== null) {
                                        const diffPct = ((fcVal - avgVal) / avgVal) * 100;
                                        const sign = diffPct >= 0 ? '+' : '';
                                        lines.push(`vs. Past Average: ${sign}${diffPct.toFixed(1)}%`);
                                    }

                                    const latest = histLatestEntry[slot];
                                    if (latest) {
                                        lines.push(`Last Recorded (${shortSlotLabel(slot, latest.year)}): ${fmtSeasonalVal(latest.value)}`);
                                    }

                                    const extraFcs = (fcSlotEntries[slot] || []).slice(1);
                                    extraFcs.forEach((extra) => {
                                        lines.push(`Next Cycle (${shortSlotLabel(slot, extra.year)}): ${fmtSeasonalVal(extra.value)}`);
                                    });

                                    return lines;
                                },
                                footer: (items) => {
                                    const slot = items[0]?.dataIndex;
                                    return (slot !== undefined && fcSlotEntries[slot]?.length) ? clickAskHint : '';
                                },
                            },
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: { display: true, text: yAxisLabel, font: { weight: '600' } },
                        },
                        x: {
                            title: {
                                display: true,
                                text: isQuarterly ? 'Calendar Quarter' : 'Calendar Month',
                                font: { weight: '600' },
                            },
                        },
                    },
                },
            });
        }
    }

    // Live AI Reveal Animation, Regenerate Button, and Scoped "Ask AI" Q&A Thread
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const summaryEl = document.getElementById('aiSummaryText');
    const recsListEl = document.getElementById('aiRecommendationsList');
    const regenBtn = document.getElementById('regenerateAiBtn');
    const regenErrorEl = document.getElementById('aiRegenError');
    const regenErrorCloseEl = document.getElementById('aiRegenErrorClose');
    const shimmerEl = document.getElementById('aiLoadingShimmer');
    const contentWrapEl = document.getElementById('aiContentWrap');
    const providerBadgeEl = document.getElementById('aiProviderBadge');
    const metaLabelEl = document.getElementById('aiMetaLabel');
    const metaTimingEl = document.getElementById('aiMetaTiming');

    regenErrorCloseEl?.addEventListener('click', () => regenErrorEl?.classList.add('d-none'));

    const escapeHtml = (str) => String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const revealTextSmoothly = (el, fullText, stepMs = 18, scrollContainer = null) => {
        if (!el || !fullText) {
            return;
        }
        if (el._revealTimer) {
            clearInterval(el._revealTimer);
            el._revealTimer = null;
        }
        const tokens = String(fullText).trim().split(/(\s+)/);
        el.textContent = '';
        let idx = 0;
        el._revealTimer = setInterval(() => {
            idx += 4;
            el.textContent = tokens.slice(0, idx).join('');
            if (scrollContainer) {
                scrollContainer.scrollTop = scrollContainer.scrollHeight;
            }
            if (idx >= tokens.length) {
                clearInterval(el._revealTimer);
                el._revealTimer = null;
            }
        }, stepMs);
    };

    if (summaryEl && summaryEl.getAttribute('data-fresh') === '1') {
        revealTextSmoothly(summaryEl, summaryEl.textContent, 16);
    }

    const renderRecommendations = (recs) => {
        if (!recsListEl) {
            return;
        }
        const badgeMap = {
            high: ['badge-soft-danger', priorityLabels.high],
            medium: ['badge-soft-warning', priorityLabels.medium],
            info: ['badge-soft-info', priorityLabels.info],
        };
        recsListEl.innerHTML = (recs || []).map((rec) => {
            const [cls, label] = badgeMap[rec.priority] || badgeMap.medium;
            const windowBadge = rec.action_window
                ? `<div class="mb-1"><span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.68rem;"><i class="bi bi-calendar-event me-1"></i>${escapeHtml(rec.action_window)}</span></div>`
                : '';
            return `<div class="rounded-3 border bg-white p-2">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                    <strong class="small">${escapeHtml(rec.title || 'Recommendation')}</strong>
                    <span class="badge ${cls} flex-shrink-0" style="font-size: 0.68rem;">${escapeHtml(label)}</span>
                </div>
                ${windowBadge}
                <p class="small text-muted mb-0">${escapeHtml(rec.detail || '')}</p>
            </div>`;
        }).join('');
    };

    regenBtn?.addEventListener('click', async () => {
        regenBtn.disabled = true;
        regenBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
        regenErrorEl?.classList.add('d-none');
        shimmerEl?.classList.remove('d-none');
        contentWrapEl?.classList.add('d-none');

        try {
            const res = await fetch(@json(route('forecasts.regenerate-ai', $activeRun)), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({}),
            });

            if (!res.ok) {
                throw new Error('Request failed');
            }

            const data = await res.json();
            const isGemini = data.provider === 'gemini';

            if (providerBadgeEl) {
                providerBadgeEl.className = `badge ${isGemini ? 'bg-primary-soft' : 'badge-soft-info'}`;
                providerBadgeEl.textContent = isGemini ? 'Gemini AI' : 'Offline Advisor';
            }
            if (metaLabelEl) {
                metaLabelEl.textContent = isGemini
                    ? 'Live AI response'
                    : 'Offline rule-based advisor';
                if (metaLabelEl.parentElement && data.model) {
                    metaLabelEl.parentElement.setAttribute('title', `Model: ${data.model}`);
                }
            }
            if (metaTimingEl) {
                const sec = data.latency_ms ? `${(Number(data.latency_ms) / 1000).toFixed(2)}s · ` : '';
                metaTimingEl.textContent = `${sec}${data.generated_at || ''}`;
            }

            shimmerEl?.classList.add('d-none');
            contentWrapEl?.classList.remove('d-none');
            renderRecommendations(data.recommendations);
            revealTextSmoothly(summaryEl, data.summary, 16);
        } catch (err) {
            shimmerEl?.classList.add('d-none');
            contentWrapEl?.classList.remove('d-none');
            regenErrorEl?.classList.remove('d-none');
        } finally {
            regenBtn.disabled = false;
            regenBtn.innerHTML = `<i class="bi bi-arrow-clockwise me-1"></i>${regenerateLabel}`;
        }
    });

    const askForm = document.getElementById('askAiForm');
    const askInput = document.getElementById('askAiInput');
    const askBtn = document.getElementById('askAiSubmitBtn');
    const askThread = document.getElementById('askAiThread');
    const askClearBtn = document.getElementById('askAiClearBtn');
    const initialChatMessages = @json($chatMessages ?? []);

    let askInFlight = false;
    let askHistory = [];

    const appendSavedMessage = (msg) => {
        if (!askThread || !msg) {
            return;
        }
        const isGemini = msg.provider === 'gemini';
        const sec = msg.latency_ms ? ` · ${(Number(msg.latency_ms) / 1000).toFixed(2)}s` : '';
        const metaHtml = isGemini
            ? `<i class="bi bi-stars me-1"></i>Google Gemini (${escapeHtml(msg.model || 'gemini')})${sec}`
            : `<i class="bi bi-cpu me-1"></i>Smart Offline Advisor${sec}`;

        const entry = document.createElement('div');
        entry.className = 'p-2 rounded-3 border';
        entry.style.background = '#f0f7f4';
        entry.innerHTML = `
            <div class="small fw-semibold text-dark mb-1">
                <span class="badge bg-white text-dark border me-1" style="font-size: 0.65rem;">${escapeHtml(youAskedLabel)}</span>
                ${escapeHtml(msg.question || '')}
            </div>
            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                <span class="fw-semibold text-primary-ct js-ai-meta" style="font-size: 0.7rem;">${metaHtml}</span>
            </div>
            <div class="small lh-base text-dark js-ai-body" style="white-space: pre-line;"></div>
        `;
        const bodyEl = entry.querySelector('.js-ai-body');
        if (bodyEl) {
            bodyEl.textContent = String(msg.answer || '');
        }
        askThread.appendChild(entry);
    };

    if (Array.isArray(initialChatMessages) && initialChatMessages.length > 0 && askThread) {
        askThread.classList.remove('d-none');
        askClearBtn?.classList.remove('d-none');
        initialChatMessages.forEach((msg) => {
            appendSavedMessage(msg);
            askHistory.push({ role: 'user', text: String(msg.question || '').slice(0, 1000) });
            askHistory.push({ role: 'assistant', text: String(msg.answer || '').slice(0, 1000) });
        });
        askHistory = askHistory.slice(-6);
        askThread.scrollTop = askThread.scrollHeight;
    }

    askClearBtn?.addEventListener('click', async () => {
        if (askInFlight) {
            return;
        }
        try {
            await fetch(@json(route('forecasts.clear-ai', $activeRun)), {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
        } catch (err) {
            // Clear locally even if network fails
        }
        if (askThread) {
            askThread.innerHTML = '';
            askThread.classList.add('d-none');
        }
        askHistory = [];
        askClearBtn.classList.add('d-none');
    });

    const starterBtns = Array.from(document.querySelectorAll('.ai-starter-q'));

    const setAskControlsDisabled = (disabled) => {
        askInFlight = disabled;
        if (askBtn) {
            askBtn.disabled = disabled;
        }
        if (askInput) {
            askInput.disabled = disabled;
        }
        starterBtns.forEach((btn) => {
            btn.disabled = disabled;
        });
    };

    const submitAiQuestion = async (question) => {
        const trimmed = (question || '').trim();
        if (askInFlight || trimmed.length < 3 || !askThread) {
            return;
        }
        setAskControlsDisabled(true);
        if (askBtn) {
            askBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
        }
        if (askInput) {
            askInput.value = '';
        }

        askThread.classList.remove('d-none');
        askClearBtn?.classList.remove('d-none');

        const entry = document.createElement('div');
        entry.className = 'p-2 rounded-3 border';
        entry.style.background = '#f0f7f4';
        entry.innerHTML = `
            <div class="small fw-semibold text-dark mb-1">
                <span class="badge bg-white text-dark border me-1" style="font-size: 0.65rem;">${escapeHtml(youAskedLabel)}</span>
                ${escapeHtml(trimmed)}
            </div>
            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                <span class="fw-semibold text-primary-ct js-ai-meta" style="font-size: 0.7rem;">
                    <i class="bi bi-stars me-1"></i>Analyzing this forecast...
                </span>
            </div>
            <div class="small lh-base text-dark js-ai-body" style="white-space: pre-line;">
                <div class="placeholder-glow"><span class="placeholder col-11 mb-1"></span><span class="placeholder col-8"></span></div>
            </div>
        `;
        askThread.appendChild(entry);
        askThread.scrollTop = askThread.scrollHeight;

        const metaEl = entry.querySelector('.js-ai-meta');
        const bodyEl = entry.querySelector('.js-ai-body');

        try {
            const res = await fetch(@json(route('forecasts.ask-ai', $activeRun)), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ question: trimmed, history: askHistory.slice(-6) }),
            });

            if (!res.ok) {
                throw new Error('Ask AI request failed');
            }

            const data = await res.json();
            const isGemini = data.provider === 'gemini';
            const sec = data.latency_ms ? ` · ${(Number(data.latency_ms) / 1000).toFixed(2)}s` : '';

            if (metaEl) {
                metaEl.innerHTML = isGemini
                    ? `<i class="bi bi-stars me-1"></i>Google Gemini (${escapeHtml(data.model)})${sec}`
                    : `<i class="bi bi-cpu me-1"></i>Smart Offline Advisor${sec}`;
            }
            askHistory.push({ role: 'user', text: trimmed });
            askHistory.push({ role: 'assistant', text: String(data.answer || '').slice(0, 1000) });
            askHistory = askHistory.slice(-6);
            revealTextSmoothly(bodyEl, data.answer, 14, askThread);
            askThread.scrollTop = askThread.scrollHeight;
        } catch (err) {
            if (metaEl) {
                metaEl.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i>Notice';
            }
            if (bodyEl) {
                bodyEl.textContent = 'Could not reach the AI advisor right now. Please try again.';
            }
        } finally {
            setAskControlsDisabled(false);
            if (askBtn) {
                askBtn.innerHTML = '<i class="bi bi-send-fill"></i>';
            }
        }
    };

    askForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        submitAiQuestion(askInput?.value || '');
    });

    starterBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const q = btn.getAttribute('data-question') || '';
            submitAiQuestion(q);
        });
    });
    @endif
});
</script>
@endpush
