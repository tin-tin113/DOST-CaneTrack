@extends('layouts.app')

@section('title', $plot->name)
@section('page_title', $plot->plot_code . ' — ' . $plot->name)
@section('page_subtitle', $plot->farm?->name . ' (' . $plot->farm?->location . ')')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="ct-kpi-card">
                <div class="ct-kpi-label">Plot Area &amp; Variety</div>
                <div class="ct-kpi-value mt-1">{{ number_format((float) $plot->area_hectares, 2) }} <span class="fs-6 fw-normal text-muted">ha</span></div>
                <div class="small text-muted mt-1">Variety: {{ $plot->sugarcane_variety ?: 'Not specified' }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ct-kpi-card">
                <div class="ct-kpi-label">Total Plot Expenses</div>
                <div class="ct-kpi-value mt-1">PHP {{ number_format((float) $expenseSummary['total_recorded_expenses'], 2) }}</div>
                <div class="small text-muted mt-1">Direct: PHP {{ number_format((float) $expenseSummary['direct_expenses'], 2) }} | Inputs: PHP {{ number_format((float) $expenseSummary['agricultural_input_costs'], 2) }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ct-kpi-card">
                <div class="ct-kpi-label">Total Plot Harvest</div>
                <div class="ct-kpi-value mt-1">{{ number_format((float) $harvestSummary['total_metric_tons'], 2) }} <span class="fs-6 fw-normal text-muted">MT</span></div>
                <div class="small text-muted mt-1">{{ number_format((float) $harvestSummary['total_kg'], 1) }} kg across {{ $harvestSummary['record_count'] }} harvest record(s)</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="ct-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Plot Information</span>
                    <span class="badge badge-soft-success">{{ $plot->statusLabel() }}</span>
                </div>
                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-muted">Plot Code</dt>
                        <dd class="col-7 fw-semibold">{{ $plot->plot_code }}</dd>

                        <dt class="col-5 text-muted">Farm</dt>
                        <dd class="col-7"><a href="{{ route('farms.show', $plot->farm) }}" class="text-decoration-none">{{ $plot->farm?->name }}</a></dd>

                        <dt class="col-5 text-muted">Farmer</dt>
                        <dd class="col-7">{{ $plot->farm?->farmer?->full_name }}</dd>

                        <dt class="col-5 text-muted">Location</dt>
                        <dd class="col-7">{{ $plot->farm?->location }}</dd>

                        <dt class="col-5 text-muted">Notes</dt>
                        <dd class="col-7">{{ $plot->notes ?: '—' }}</dd>
                    </dl>

                    <div class="d-flex flex-wrap gap-2 mt-4">
                        @can('update', $plot)
                            <a href="{{ route('farm-plots.edit', $plot) }}" class="btn btn-primary btn-sm">Edit Plot</a>
                        @endcan
                        <a href="{{ route('cultivation-activities.create', ['farm_plot_id' => $plot->id]) }}" class="btn btn-outline-primary btn-sm">Log Activity</a>
                        <a href="{{ route('harvest-records.create', ['farm_plot_id' => $plot->id]) }}" class="btn btn-outline-success btn-sm">Log Harvest</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="ct-card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Cropping Cycles ({{ $plot->croppingCycles->count() }})</span>
                    @can('create', \App\Models\CroppingCycle::class)
                        <a href="{{ route('cropping-cycles.create', ['farm_plot_id' => $plot->id]) }}" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus-lg me-1"></i>New Cycle
                        </a>
                    @endcan
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Cycle Code</th>
                                <th>Cycle Name</th>
                                <th>Planting</th>
                                <th>Est. Harvest</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($plot->croppingCycles as $cycle)
                                <tr>
                                    <td><a href="{{ route('cropping-cycles.show', $cycle) }}" class="fw-semibold text-decoration-none">{{ $cycle->cycle_code }}</a></td>
                                    <td>{{ $cycle->cycle_name }}</td>
                                    <td class="small">{{ $cycle->planting_date->format('M d, Y') }}</td>
                                    <td class="small">{{ $cycle->expected_harvest_date->format('M d, Y') }}</td>
                                    <td><span class="badge badge-soft-info">{{ $cycle->statusLabel() }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center py-4 text-muted">No cropping cycles assigned to this plot yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

