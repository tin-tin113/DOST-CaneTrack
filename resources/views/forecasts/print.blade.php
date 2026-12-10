<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forecast Report #{{ $run->id }} — CaneTrack</title>
    @vite(['resources/css/app.css'])
    <style>
        body {
            background: #ffffff;
            color: #111827;
            padding: 1.5rem;
        }
        .report-header {
            border-bottom: 2px solid #1b4d3e;
            padding-bottom: 1rem;
            margin-bottom: 1.25rem;
        }
        .report-kpi {
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            padding: 0.75rem 0.9rem;
            background: #f9fafb;
        }
        .report-kpi-label {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #6b7280;
            font-weight: 600;
        }
        .report-kpi-value {
            font-size: 1.15rem;
            font-weight: 700;
            color: #1b4d3e;
        }
        .peak-row {
            background-color: rgba(217, 119, 6, 0.1) !important;
        }
        @media print {
            body {
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .report-kpi, .card-block {
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
@php
    $isExpense = $run->target_metric === \App\Models\ForecastRun::METRIC_EXPENSES_PHP;
    $isQuarterly = $run->frequency === \App\Models\ForecastRun::FREQ_QUARTERLY;
    $periodUnit = $isQuarterly ? 'Quarters' : 'Months';
    $periodUnitSingular = $isQuarterly ? 'Quarter' : 'Month';
    $unitShort = $run->unitShort();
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

    $peak = $run->peakForecastPeriod();
    $peakPeriodCode = $peak['period'] ?? null;
    $metrics = $run->metrics ?? [];
    $mape = $metrics['mape'] ?? null;
    $wape = $metrics['wape'] ?? null;
    $pctMetricLabel = $metrics['pct_metric_label'] ?? 'MAPE';
    $rating = $metrics['accuracy_rating'] ?? 'Not Available';
    $histSeries = $run->historical_series ?? [];
    $lastHistoricalVal = count($histSeries) > 0 ? (float) ($histSeries[count($histSeries) - 1]['value'] ?? 0) : null;
    $isPsa = $run->data_source === \App\Models\ForecastRun::SOURCE_PSA_BENCHMARK;
@endphp

<div class="container-fluid" style="max-width: 1020px;">
    <div class="no-print d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 p-3 bg-light border rounded">
        <span class="small text-muted">
            Print-friendly SARIMA forecast &amp; AI advisory report generated from CaneTrack Run #{{ $run->id }}.
        </span>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">
                <i class="bi bi-printer me-1"></i>Print / Save PDF
            </button>
            <a href="{{ route('forecasts.csv', $run) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-download me-1"></i>{{ __('canetrack.forecasts.export_csv') }}
            </a>
            <a href="{{ route('forecasts.show', $run) }}" class="btn btn-outline-secondary btn-sm">
                Back to Forecast
            </a>
        </div>
    </div>

    <!-- Official CaneTrack Header -->
    <div class="report-header d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h1 class="h4 fw-bold mb-1" style="color: #1b4d3e;">
                CaneTrack &mdash; SARIMA Forecast &amp; AI Advisory Report
            </h1>
            <div class="small text-muted">
                Sugarcane Production and Harvest Monitoring System &middot; Brgy. Matab-ang, Talisay City, Negros Occidental
            </div>
        </div>
        <div class="text-end small">
            <div><strong>Forecast Run:</strong> #{{ $run->id }} ({{ $run->created_at->format('M d, Y h:i A') }})</div>
            <div><strong>Printed:</strong> {{ $generatedAt->format('F d, Y h:i A') }}</div>
            <div><strong>Prepared By:</strong> {{ $generatedBy->name }} ({{ $generatedBy->roleLabel() }})</div>
        </div>
    </div>

    <!-- Run Scope & Configuration Summary -->
    <div class="p-3 mb-3 rounded border bg-light small">
        <div class="row g-2">
            <div class="col-sm-6">
                <strong>Data Source:</strong>
                {{ $isPsa ? __('canetrack.forecasts.badge_psa') : __('canetrack.forecasts.badge_db') }}
            </div>
            <div class="col-sm-6">
                <strong>Scope:</strong> {{ $run->source_label }}
            </div>
            <div class="col-sm-6">
                <strong>Target Metric:</strong> {{ $run->metricLabel() }}
            </div>
            <div class="col-sm-6">
                <strong>Interval &amp; Horizon:</strong> {{ ucfirst($run->frequency) }} &middot; Next {{ $run->horizon }} {{ $periodUnit }}
            </div>
        </div>
    </div>

    <!-- KPI & Model Validation Summary -->
    <div class="row g-2 mb-4">
        <div class="col-6 col-md-3">
            <div class="report-kpi h-100">
                <div class="report-kpi-label">{{ __('canetrack.forecasts.kpi_total', ['count' => $run->horizon, 'unit' => $periodUnitSingular]) }}</div>
                <div class="report-kpi-value mt-1">{{ $fmtValue($run->projectedTotal()) }}</div>
                <div class="small text-muted mt-1">{{ __('canetrack.forecasts.kpi_total_sub', ['units' => strtolower($periodUnit)]) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="report-kpi h-100">
                <div class="report-kpi-label">{{ __('canetrack.forecasts.kpi_peak') }}</div>
                <div class="report-kpi-value mt-1">{{ $peak ? $fmtPeriod($peak['period']) : '—' }}</div>
                <div class="small text-muted mt-1">
                    {{ __('canetrack.forecasts.kpi_peak_sub') }} <strong>{{ $peak ? $fmtValue((float) $peak['forecast']) : '—' }}</strong>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="report-kpi h-100">
                <div class="report-kpi-label">{{ __('canetrack.forecasts.col_model') }}</div>
                <div class="fw-bold mt-1" style="color: #1b4d3e;">{{ $run->model_used }}</div>
                <div class="small text-muted mt-1">
                    {{ __('canetrack.forecasts.trained_on', ['count' => $run->historical_count, 'units' => strtolower($periodUnit)]) }}
                    @if($run->is_fallback)
                        &middot; Non-seasonal
                    @else
                        &middot; <em>s</em> = {{ $isQuarterly ? '4' : '12' }}
                    @endif
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="report-kpi h-100">
                <div class="report-kpi-label">{{ __('canetrack.forecasts.kpi_accuracy') }} ({{ $pctMetricLabel }})</div>
                <div class="report-kpi-value mt-1">
                    {{ $mape !== null ? number_format((float) $mape, 2).'%' : 'N/A' }}
                    <span class="small fw-normal text-muted">({{ $rating }})</span>
                </div>
                <div class="small text-muted mt-1">
                    @if($wape !== null && $pctMetricLabel !== 'WAPE')
                        WAPE: {{ number_format((float) $wape, 2) }}% &middot;
                    @endif
                    MAE: {{ isset($metrics['mae']) ? number_format((float) $metrics['mae'], 2) : '—' }} {{ $unitShort }} &middot;
                    RMSE: {{ isset($metrics['rmse']) ? number_format((float) $metrics['rmse'], 2) : '—' }} {{ $unitShort }}
                    @if(!empty($metrics['test_periods']))
                        <br>{{ __('canetrack.forecasts.tested_on', ['count' => $metrics['test_periods'], 'units' => strtolower($periodUnit)]) }}
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($run->is_fallback && $run->model_notice)
        <div class="alert alert-warning py-2 px-3 small mb-3">
            <strong>Limited Historical Series Notice:</strong> {{ $run->model_notice }}
        </div>
    @endif

    <!-- Forecast Breakdown Table -->
    <div class="card-block mb-4">
        <h2 class="h6 fw-bold mb-2" style="color: #1b4d3e;">
            1. {{ __('canetrack.forecasts.table_title') }} ({{ $run->metricLabel() }})
        </h2>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('canetrack.forecasts.col_period') }}</th>
                        <th class="text-end">{{ __('canetrack.forecasts.col_predicted') }}</th>
                        <th class="text-end">{{ __('canetrack.forecasts.col_trend') }}</th>
                        <th class="text-end">{{ __('canetrack.forecasts.col_low') }} (95% CI)</th>
                        <th class="text-end">{{ __('canetrack.forecasts.col_high') }} (95% CI)</th>
                    </tr>
                </thead>
                <tbody>
                    @php $prevVal = $lastHistoricalVal; @endphp
                    @foreach($run->forecast_series ?? [] as $point)
                        @php
                            $fcVal = (float) $point['forecast'];
                            $isPeakRow = $peakPeriodCode !== null && $point['period'] === $peakPeriodCode;
                            $pctDiff = ($prevVal !== null && $prevVal > 0)
                                ? (($fcVal - $prevVal) / $prevVal) * 100
                                : null;
                            $prevVal = $fcVal;
                        @endphp
                        <tr class="{{ $isPeakRow ? 'peak-row' : '' }}">
                            <td class="fw-medium">
                                {{ $fmtPeriod($point['period']) }}
                                <span class="small text-muted">({{ $point['period'] }})</span>
                                @if($isPeakRow)
                                    <span class="badge bg-warning text-dark ms-1" style="font-size: 0.65rem;">{{ __('canetrack.forecasts.peak_badge') }}</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold">{{ $fmtValue($fcVal) }}</td>
                            <td class="text-end small">
                                @if($pctDiff === null)
                                    —
                                @elseif(abs($pctDiff) < 0.5)
                                    0.0%
                                @elseif($pctDiff > 0)
                                    +{{ number_format($pctDiff, 1) }}%
                                @else
                                    {{ number_format($pctDiff, 1) }}%
                                @endif
                            </td>
                            <td class="text-end text-muted">{{ $fmtValue((float) $point['lower']) }}</td>
                            <td class="text-end text-muted">{{ $fmtValue((float) $point['upper']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light fw-semibold">
                    <tr>
                        <td>{{ __('canetrack.forecasts.col_total') }} ({{ $run->horizon }} {{ $periodUnit }})</td>
                        <td class="text-end">{{ $fmtValue($run->projectedTotal()) }}</td>
                        <td class="text-end">—</td>
                        <td class="text-end text-muted">{{ $fmtValue((float) collect($run->forecast_series ?? [])->sum('lower')) }}</td>
                        <td class="text-end text-muted">{{ $fmtValue((float) collect($run->forecast_series ?? [])->sum('upper')) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- AI Executive Summary & Recommended Actions -->
    <div class="card-block mb-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h6 fw-bold mb-0" style="color: #1b4d3e;">
                2. {{ __('canetrack.forecasts.ai_title') }} — {{ __('canetrack.forecasts.ai_summary') }} &amp; {{ __('canetrack.forecasts.ai_actions') }}
            </h2>
            <span class="small text-muted">
                Engine: {{ $run->ai_provider === 'gemini' ? 'Google Gemini ('.($run->ai_model ?: 'gemini').')' : 'Smart Offline Advisor' }}
            </span>
        </div>

        <div class="p-3 rounded border bg-light small lh-base mb-3" style="white-space: pre-line;">{{ $run->ai_summary }}</div>

        @if(!empty($run->ai_recommendations))
            <table class="table table-bordered table-sm mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th style="width: 28%;">Action Item</th>
                        <th style="width: 14%;">Priority</th>
                        <th>Recommendation Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($run->ai_recommendations as $rec)
                        @php
                            $prio = $rec['priority'] ?? 'medium';
                            $prioLabel = match ($prio) {
                                'high' => __('canetrack.forecasts.priority_high'),
                                'medium' => __('canetrack.forecasts.priority_medium'),
                                default => __('canetrack.forecasts.priority_advisory'),
                            };
                        @endphp
                        <tr>
                            <td class="fw-semibold">
                                {{ $rec['title'] ?? 'Recommendation' }}
                                @if(!empty($rec['action_window']))
                                    <div class="small fw-normal text-muted mt-1">{{ $rec['action_window'] }}</div>
                                @endif
                            </td>
                            <td>{{ $prioLabel }}</td>
                            <td>{{ $rec['detail'] ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <!-- Advisory Scope & Footer -->
    <div class="pt-3 border-top small text-muted">
        <p class="mb-2">
            <strong>Disclaimer:</strong> {{ __('canetrack.forecasts.ai_scope_note') }}
        </p>
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <span>CaneTrack Official Forecast Report &middot; Methodology: SARIMA Out-of-Sample RMSE Selection (Lewis, 1982; Hyndman &amp; Athanasopoulos)</span>
            <span>Historical Periods Analyzed: {{ $run->historical_count }} {{ strtolower($periodUnit) }}</span>
        </div>
    </div>
</div>
</body>
</html>

