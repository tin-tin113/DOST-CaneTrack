@extends('layouts.app')

@section('title', 'Harvest Monitoring')
@section('page_title', 'Harvest Monitoring')
@section('page_subtitle', 'Record harvest weights, normalize quantities to kilograms (kg), and view plot, cycle, and historical totals')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="ct-kpi-card">
                <div class="ct-kpi-label">Total Harvested (Base Unit)</div>
                <div class="ct-kpi-value text-primary-ct mt-1">{{ number_format((float) $summary['total_kg'], 1) }} <span class="fs-6 fw-normal text-muted">kg</span></div>
                <div class="small text-muted mt-1">{{ $summary['record_count'] }} harvest record(s) across authorized farms</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ct-kpi-card">
                <div class="ct-kpi-label">Metric Ton Equivalent</div>
                <div class="ct-kpi-value mt-1">{{ number_format((float) $summary['total_metric_tons'], 3) }} <span class="fs-6 fw-normal text-muted">MT</span></div>
                <div class="small text-muted mt-1">1 Metric Ton (MT) = 1,000 kg</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ct-kpi-card">
                <div class="ct-kpi-label">Historical Annual Totals</div>
                @if(empty($summary['historical_by_year']))
                    <div class="small text-muted mt-2">No historical harvest records yet.</div>
                @else
                    <div class="small mt-1">
                        @foreach($summary['historical_by_year'] as $yr)
                            <div class="d-flex justify-content-between">
                                <span class="fw-medium">{{ $yr['year'] }}:</span>
                                <span>{{ number_format((float) $yr['total_mt'], 2) }} MT ({{ number_format((float) $yr['total_kg'], 0) }} kg)</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="ct-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('harvest-records.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="search" class="form-label small fw-medium">{{ __('canetrack.actions.search') }}</label>
                    <input type="text" id="search" name="search" value="{{ $filters['search'] }}" class="form-control form-control-sm" placeholder="Plot, cycle, or remarks...">
                </div>
                <div class="col-md-2">
                    <label for="farm_plot_id" class="form-label small fw-medium">Farm Plot</label>
                    <select id="farm_plot_id" name="farm_plot_id" data-plot-select="cropping_cycle_id" class="form-select form-select-sm">
                        <option value="">All Plots</option>
                        @foreach($plots as $plot)
                            <option value="{{ $plot->id }}" @selected($filters['plotId'] == $plot->id)>{{ $plot->plot_code }} — {{ $plot->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="cropping_cycle_id" class="form-label small fw-medium">Cropping Cycle</label>
                    <select id="cropping_cycle_id" name="cropping_cycle_id" class="form-select form-select-sm">
                        <option value="">All Cycles</option>
                        @foreach($cycles as $cycle)
                            <option value="{{ $cycle->id }}" data-plot-id="{{ $cycle->farm_plot_id }}" @selected($filters['cycleId'] == $cycle->id)>{{ $cycle->cycle_code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="unit" class="form-label small fw-medium">Unit</label>
                    <select id="unit" name="unit" class="form-select form-select-sm">
                        <option value="">All Units</option>
                        @foreach(\App\Models\HarvestRecord::localizedUnits() as $key => $label)
                            <option value="{{ $key }}" @selected($filters['unit'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-1">
                    <label for="date_from" class="form-label small fw-medium">From</label>
                    <input type="date" id="date_from" name="date_from" value="{{ $filters['dateFrom'] }}" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-1">
                    <label for="date_to" class="form-label small fw-medium">To</label>
                    <input type="date" id="date_to" name="date_to" value="{{ $filters['dateTo'] }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1" title="{{ __('canetrack.actions.filter') }}" aria-label="{{ __('canetrack.actions.filter') }}"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('harvest-records.index') }}" class="btn btn-outline-secondary btn-sm" title="{{ __('canetrack.actions.reset') }}" aria-label="{{ __('canetrack.actions.reset') }}"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="ct-card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Harvest History ({{ $harvests->total() }})</span>
            @can('create', \App\Models\HarvestRecord::class)
                <a href="{{ route('harvest-records.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Add Harvest Record
                </a>
            @endcan
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Harvest Date</th>
                        <th>Farm Plot</th>
                        <th>Cropping Cycle</th>
                        <th class="text-end">Recorded Qty</th>
                        <th class="text-end">Base Unit (kg)</th>
                        <th class="text-end">Metric Tons</th>
                        <th>Remarks</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($harvests as $harvest)
                        <tr>
                            <td class="text-nowrap small">{{ $harvest->harvest_date->format('M d, Y') }}</td>
                            <td class="small">
                                <div class="fw-medium">{{ $harvest->farmPlot?->plot_code }} — {{ $harvest->farmPlot?->name }}</div>
                                <div class="text-muted">{{ $harvest->farmPlot?->farm?->name }}</div>
                            </td>
                            <td class="small">
                                <div class="fw-medium">{{ $harvest->croppingCycle?->cycle_code }}</div>
                                <div class="text-muted">{{ $harvest->croppingCycle?->cycle_name }}</div>
                            </td>
                            <td class="text-end text-nowrap small">{{ \App\Models\HarvestRecord::formatDecimal($harvest->quantity) }} {{ $harvest->unit }}</td>
                            <td class="text-end text-nowrap fw-semibold text-success">{{ number_format((float) $harvest->quantity_kg, 1) }} kg</td>
                            <td class="text-end text-nowrap small">{{ number_format((float) \App\Models\HarvestRecord::kilogramsToMetricTons($harvest->quantity_kg), 3) }} MT</td>
                            <td class="small text-muted">{{ $harvest->remarks ?: '—' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('harvest-records.show', $harvest) }}" class="btn btn-sm btn-outline-secondary" title="View" aria-label="View harvest"><i class="bi bi-eye"></i></a>
                                @can('update', $harvest)
                                    <a href="{{ route('harvest-records.edit', $harvest) }}" class="btn btn-sm btn-outline-primary" title="Edit" aria-label="Edit harvest"><i class="bi bi-pencil"></i></a>
                                @endcan
                                @can('delete', $harvest)
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-delete-url="{{ route('harvest-records.destroy', $harvest) }}" data-delete-label="this harvest record" title="Delete" aria-label="Delete harvest"><i class="bi bi-trash"></i></button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-5 text-muted">No harvest records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($harvests->hasPages())
            <div class="card-footer bg-white">{{ $harvests->links() }}</div>
        @endif
    </div>

    <!-- Automatic Harvest Summaries by Plot & by Cropping Cycle -->
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="ct-card h-100">
                <div class="card-header">Total Harvested Quantity per Farm Plot</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Plot</th><th>Farm</th><th class="text-end">Total (kg)</th><th class="text-end">Total (MT)</th></tr></thead>
                        <tbody>
                            @forelse($summary['by_plot'] as $row)
                                <tr>
                                    <td class="small fw-medium">{{ $row['plot_code'] }} — {{ $row['plot_name'] }}</td>
                                    <td class="small text-muted">{{ $row['farm_name'] }}</td>
                                    <td class="text-end small fw-semibold">{{ number_format((float) $row['total_kg'], 1) }}</td>
                                    <td class="text-end small text-primary-ct fw-semibold">{{ number_format((float) $row['total_mt'], 3) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center py-3 text-muted small">No plot totals yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="ct-card h-100">
                <div class="card-header">Total Harvested Quantity per Cropping Cycle</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Cycle</th><th>Plot</th><th class="text-end">Total (kg)</th><th class="text-end">Total (MT)</th></tr></thead>
                        <tbody>
                            @forelse($summary['by_cycle'] as $row)
                                <tr>
                                    <td class="small fw-medium">{{ $row['cycle_code'] }} — {{ $row['cycle_name'] }}</td>
                                    <td class="small text-muted">{{ $row['plot_name'] }}</td>
                                    <td class="text-end small fw-semibold">{{ number_format((float) $row['total_kg'], 1) }}</td>
                                    <td class="text-end small text-primary-ct fw-semibold">{{ number_format((float) $row['total_mt'], 3) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center py-3 text-muted small">No cycle totals yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

