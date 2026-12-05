@extends('layouts.app')

@section('title', __('canetrack.nav.dashboard'))
@section('page_title', __('canetrack.dashboard.title'))
@section('page_subtitle', auth()->user()->isAdmin() ? __('canetrack.dashboard.subtitle_admin') : __('canetrack.dashboard.subtitle_recordkeeper'))

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        @if(auth()->user()->isRecordkeeper())
            <div class="alert alert-light border d-flex flex-wrap align-items-center gap-2 mb-0 flex-grow-1">
                <i class="bi bi-geo-alt-fill text-primary-ct"></i>
                <strong>{{ __('canetrack.dashboard.assigned_farms') }}</strong>
                @if($assignedFarms->isEmpty())
                    <span class="text-muted">{{ __('canetrack.dashboard.no_assigned_farms') }}</span>
                @else
                    @foreach($assignedFarms as $farm)
                        <span class="badge bg-primary-soft">{{ $farm->farm_code }} &mdash; {{ $farm->name }}</span>
                    @endforeach
                @endif
            </div>
        @else
            <div class="small text-muted">
                <i class="bi bi-calendar3 me-1"></i>{{ now()->format('F d, Y') }}
            </div>
        @endif

        <div class="d-flex flex-wrap gap-2 ms-auto">
            @can('create', \App\Models\CultivationActivity::class)
                <div class="dropdown">
                    <button class="btn btn-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-plus-circle me-1"></i>{{ __('canetrack.dashboard.quick_record') }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('cultivation-activities.create') }}"><i class="bi bi-clipboard2-check me-2 text-primary-ct"></i>{{ __('canetrack.nav.cultivation_activities') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('agricultural-inputs.create') }}"><i class="bi bi-box-seam me-2 text-primary-ct"></i>{{ __('canetrack.nav.agricultural_inputs') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('production-expenses.create') }}"><i class="bi bi-cash-stack me-2 text-primary-ct"></i>{{ __('canetrack.nav.production_expenses') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('harvest-records.create') }}"><i class="bi bi-truck me-2 text-primary-ct"></i>{{ __('canetrack.nav.harvest_monitoring') }}</a></li>
                    </ul>
                </div>
            @endcan
            <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-file-earmark-bar-graph me-1"></i>{{ __('canetrack.dashboard.open_reports') }}
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-4">
            <div class="ct-kpi-card d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="ct-kpi-label">{{ __('canetrack.dashboard.kpi_farmers') }}</div>
                    <div class="ct-kpi-value mt-1">{{ number_format($kpis['total_farmers']) }}</div>
                    <div class="small text-muted mt-1">
                        <a href="{{ route('farmers.index') }}" class="text-decoration-none">{{ __('canetrack.dashboard.kpi_farmers_link') }} <i class="bi bi-arrow-right-short"></i></a>
                    </div>
                </div>
                <span class="ct-kpi-icon bg-primary-soft"><i class="bi bi-people-fill"></i></span>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="ct-kpi-card d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="ct-kpi-label">{{ __('canetrack.dashboard.kpi_farms_plots') }}</div>
                    <div class="ct-kpi-value mt-1">{{ number_format($kpis['total_farms']) }} <span class="fs-6 fw-normal text-muted">farms</span> / {{ number_format($kpis['total_plots']) }} <span class="fs-6 fw-normal text-muted">plots</span></div>
                    <div class="small text-muted mt-1">
                        <a href="{{ route('farms.index') }}" class="text-decoration-none">{{ __('canetrack.dashboard.kpi_farms_plots_link') }} <i class="bi bi-arrow-right-short"></i></a>
                    </div>
                </div>
                <span class="ct-kpi-icon bg-primary-soft"><i class="bi bi-grid-1x2-fill"></i></span>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="ct-kpi-card d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="ct-kpi-label">{{ __('canetrack.dashboard.kpi_active_cycles') }}</div>
                    <div class="ct-kpi-value mt-1">{{ number_format($kpis['active_cycles']) }}</div>
                    <div class="small text-muted mt-1">
                        <a href="{{ route('cropping-cycles.index') }}" class="text-decoration-none">{{ __('canetrack.dashboard.kpi_cycles_link') }} <i class="bi bi-arrow-right-short"></i></a>
                    </div>
                </div>
                <span class="ct-kpi-icon badge-soft-info"><i class="bi bi-calendar3-range-fill"></i></span>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="ct-kpi-card d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="ct-kpi-label">{{ __('canetrack.dashboard.kpi_inputs') }}</div>
                    <div class="ct-kpi-value mt-1">{{ number_format($kpis['total_inputs_count']) }} <span class="fs-6 fw-normal text-muted">entries</span></div>
                    <div class="small text-muted mt-1">Input Cost: <strong>PHP {{ number_format((float) $kpis['total_input_costs'], 2) }}</strong></div>
                    <div class="small text-muted mt-1">
                        <a href="{{ route('agricultural-inputs.index') }}" class="text-decoration-none">{{ __('canetrack.dashboard.kpi_inputs_link') }} <i class="bi bi-arrow-right-short"></i></a>
                    </div>
                </div>
                <span class="ct-kpi-icon badge-soft-warning"><i class="bi bi-box-seam-fill"></i></span>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="ct-kpi-card d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="ct-kpi-label">{{ __('canetrack.dashboard.kpi_expenses') }}</div>
                    <div class="ct-kpi-value mt-1">PHP {{ number_format((float) $kpis['total_expenses'], 2) }}</div>
                    <div class="small text-muted mt-1">Direct (PHP {{ number_format((float) $kpis['direct_expenses'], 2) }}) + Inputs (no duplication)</div>
                    <div class="small text-muted mt-1">
                        <a href="{{ route('production-expenses.index') }}" class="text-decoration-none">{{ __('canetrack.dashboard.kpi_expenses_link') }} <i class="bi bi-arrow-right-short"></i></a>
                    </div>
                </div>
                <span class="ct-kpi-icon badge-soft-danger"><i class="bi bi-cash-stack"></i></span>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="ct-kpi-card d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="ct-kpi-label">{{ __('canetrack.dashboard.kpi_harvest') }}</div>
                    <div class="ct-kpi-value mt-1">{{ number_format((float) $kpis['total_harvest_mt'], 2) }} <span class="fs-6 fw-normal text-muted">MT</span></div>
                    <div class="small text-muted mt-1">{{ number_format((float) $kpis['total_harvest_kg'], 1) }} kg across {{ number_format($kpis['harvest_records_count']) }} harvest logs</div>
                    <div class="small text-muted mt-1">
                        <a href="{{ route('harvest-records.index') }}" class="text-decoration-none">{{ __('canetrack.dashboard.kpi_harvest_link') }} <i class="bi bi-arrow-right-short"></i></a>
                    </div>
                </div>
                <span class="ct-kpi-icon badge-soft-success"><i class="bi bi-truck"></i></span>
            </div>
        </div>
    </div>

    <!-- Chart.js Visualizations -->
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="ct-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-bar-chart-fill text-primary-ct me-2"></i>{{ __('canetrack.dashboard.chart_harvest_cycle') }}</span>
                    <span class="small text-muted">Metric Tons (MT)</span>
                </div>
                <div class="card-body">
                    @if(empty($charts['harvest_by_cycle']['labels']))
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-bar-chart fs-1 d-block mb-2 opacity-50"></i>
                            <p class="mb-1 fw-medium">No harvest records available yet.</p>
                            <p class="small mb-3">Record harvest outputs to visualize yields across cropping cycles.</p>
                            @can('create', \App\Models\HarvestRecord::class)
                                <a href="{{ route('harvest-records.create') }}" class="btn btn-sm btn-primary">Record Harvest</a>
                            @endcan
                        </div>
                    @else
                        <div style="height: 300px; position: relative;">
                            <canvas id="harvestByCycleChart"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="ct-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-pie-chart-fill text-primary-ct me-2"></i>{{ __('canetrack.dashboard.chart_expenses_cat') }}</span>
                    <span class="small text-muted">PHP (No Duplication)</span>
                </div>
                <div class="card-body">
                    @if(empty($charts['expenses_by_category']['labels']))
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-pie-chart fs-1 d-block mb-2 opacity-50"></i>
                            <p class="mb-1 fw-medium">No expense or input costs recorded yet.</p>
                            <p class="small mb-3">Add agricultural inputs or direct production expenses to see cost breakdown.</p>
                            @can('create', \App\Models\ProductionExpense::class)
                                <a href="{{ route('production-expenses.create') }}" class="btn btn-sm btn-primary">Add Expense</a>
                            @endcan
                        </div>
                    @else
                        <div style="height: 300px; position: relative;">
                            <canvas id="expensesByCategoryChart"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="ct-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-graph-up-arrow text-primary-ct me-2"></i>{{ __('canetrack.dashboard.chart_harvest_plot') }}</span>
                    <span class="small text-muted">Metric Tons (MT)</span>
                </div>
                <div class="card-body">
                    @if(empty($charts['harvest_by_plot']['labels']))
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-grid-3x3-gap fs-2 d-block mb-2 opacity-50"></i>
                            <p class="mb-0 small">No plot-level harvest records available yet.</p>
                        </div>
                    @else
                        <div style="height: 270px; position: relative;">
                            <canvas id="harvestByPlotChart"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Production Activities & Recent Harvest Records -->
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="ct-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-clipboard2-check text-primary-ct me-2"></i>{{ __('canetrack.dashboard.recent_activities') }}</span>
                    <a href="{{ route('cultivation-activities.index') }}" class="btn btn-sm btn-outline-primary">{{ __('canetrack.dashboard.view_all') }}</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Activity</th>
                                <th>Plot / Cycle</th>
                                <th>Responsible</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentActivities as $activity)
                                <tr>
                                    <td class="text-nowrap small">{{ $activity->activity_date->format('M d, Y') }}</td>
                                    <td>
                                        <span class="badge bg-primary-soft">{{ $activity->activityTypeLabel() }}</span>
                                        <div class="small text-muted text-truncate" style="max-width: 200px;">{{ $activity->description }}</div>
                                    </td>
                                    <td class="small">
                                        <div class="fw-medium">{{ $activity->farmPlot?->plot_code }}</div>
                                        <div class="text-muted">{{ $activity->croppingCycle?->cycle_code }}</div>
                                    </td>
                                    <td class="small">{{ $activity->responsible_person }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        {{ __('canetrack.dashboard.no_activities') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="ct-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-truck text-primary-ct me-2"></i>{{ __('canetrack.dashboard.recent_harvests') }}</span>
                    <a href="{{ route('harvest-records.index') }}" class="btn btn-sm btn-outline-primary">{{ __('canetrack.dashboard.view_all') }}</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Plot / Cycle</th>
                                <th class="text-end">Recorded</th>
                                <th class="text-end">Base (kg)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentHarvests as $harvest)
                                <tr>
                                    <td class="text-nowrap small">{{ $harvest->harvest_date->format('M d, Y') }}</td>
                                    <td class="small">
                                        <div class="fw-medium">{{ $harvest->farmPlot?->name }}</div>
                                        <div class="text-muted">{{ $harvest->croppingCycle?->cycle_code }}</div>
                                    </td>
                                    <td class="text-end text-nowrap small fw-medium">
                                        {{ number_format((float) $harvest->quantity, 2) }} {{ $harvest->unit }}
                                    </td>
                                    <td class="text-end text-nowrap small text-success fw-semibold">
                                        {{ number_format((float) $harvest->quantity_kg, 1) }} kg
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        {{ __('canetrack.dashboard.no_harvests') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (!window.Chart) {
        return;
    }

    const chartData = @json($charts);
    const palette = ['#1b4d3e', '#2d6a4f', '#40916c', '#52b788', '#d97706', '#0284c7', '#7c3aed', '#dc2626', '#475569'];

    const cycleCanvas = document.getElementById('harvestByCycleChart');
    if (cycleCanvas && chartData.harvest_by_cycle.labels.length > 0) {
        new window.Chart(cycleCanvas, {
            type: 'bar',
            data: {
                labels: chartData.harvest_by_cycle.labels,
                datasets: [{
                    label: 'Harvested Quantity (MT)',
                    data: chartData.harvest_by_cycle.values_mt,
                    backgroundColor: '#1b4d3e',
                    borderRadius: 6,
                    maxBarThickness: 44
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const kg = chartData.harvest_by_cycle.values_kg[ctx.dataIndex] || 0;
                                return `${ctx.parsed.y.toLocaleString()} MT (${kg.toLocaleString()} kg)`;
                            }
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: true, title: { display: true, text: 'Metric Tons (MT)' } }
                }
            }
        });
    }

    const expenseCanvas = document.getElementById('expensesByCategoryChart');
    if (expenseCanvas && chartData.expenses_by_category.labels.length > 0) {
        new window.Chart(expenseCanvas, {
            type: 'doughnut',
            data: {
                labels: chartData.expenses_by_category.labels,
                datasets: [{
                    data: chartData.expenses_by_category.values,
                    backgroundColor: palette,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `${ctx.label}: PHP ${Number(ctx.parsed).toLocaleString('en-PH', { minimumFractionDigits: 2 })}`
                        }
                    }
                }
            }
        });
    }

    const plotCanvas = document.getElementById('harvestByPlotChart');
    if (plotCanvas && chartData.harvest_by_plot.labels.length > 0) {
        new window.Chart(plotCanvas, {
            type: 'bar',
            data: {
                labels: chartData.harvest_by_plot.labels,
                datasets: [{
                    label: 'Harvested Quantity (MT)',
                    data: chartData.harvest_by_plot.values_mt,
                    backgroundColor: '#2d6a4f',
                    borderRadius: 6,
                    maxBarThickness: 32
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const kg = chartData.harvest_by_plot.values_kg[ctx.dataIndex] || 0;
                                return `${ctx.parsed.x.toLocaleString()} MT (${kg.toLocaleString()} kg)`;
                            }
                        }
                    }
                },
                scales: {
                    x: { beginAtZero: true, title: { display: true, text: 'Metric Tons (MT)' } }
                }
            }
        });
    }
});
</script>
@endpush

