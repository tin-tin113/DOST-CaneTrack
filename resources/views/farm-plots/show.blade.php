@extends('layouts.app')

@section('title', $plot->name)
@section('page_title', $plot->plot_code . ' — ' . $plot->name)
@section('page_subtitle', $plot->farm?->name . ' (' . $plot->farm?->location . ')')

@section('content')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ route('farms.index') }}" class="text-decoration-none">Farms &amp; Plots</a></li>
            @if($plot->farm)
                <li class="breadcrumb-item"><a href="{{ route('farms.show', $plot->farm) }}" class="text-decoration-none">{{ $plot->farm->farm_code }}</a></li>
            @endif
            <li class="breadcrumb-item active" aria-current="page">{{ $plot->plot_code }}</li>
        </ol>
    </nav>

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
                    <span class="badge {{ $plot->statusBadgeClass() }}">{{ $plot->statusLabel() }}</span>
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
                                    <td><span class="badge {{ $cycle->statusBadgeClass() }}">{{ $cycle->statusLabel() }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center py-4 text-muted">No cropping cycles assigned to this plot yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="ct-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span>Recent Plot Records</span>
                    <ul class="nav nav-pills nav-fill small gap-1" id="plotRecordsTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active py-1 px-2" id="plot-act-tab" data-bs-toggle="tab" data-bs-target="#plot-act-pane" type="button" role="tab">Activities ({{ $plot->cultivationActivities->count() }})</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-1 px-2" id="plot-inp-tab" data-bs-toggle="tab" data-bs-target="#plot-inp-pane" type="button" role="tab">Inputs ({{ $plot->agriculturalInputs->count() }})</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-1 px-2" id="plot-exp-tab" data-bs-toggle="tab" data-bs-target="#plot-exp-pane" type="button" role="tab">Expenses ({{ $plot->productionExpenses->count() }})</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-1 px-2" id="plot-harv-tab" data-bs-toggle="tab" data-bs-target="#plot-harv-pane" type="button" role="tab">Harvests ({{ $plot->harvestRecords->count() }})</button>
                        </li>
                    </ul>
                </div>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="plot-act-pane" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0">
                                <thead><tr><th>Date</th><th>Cycle</th><th>Activity</th><th>Responsible</th></tr></thead>
                                <tbody>
                                    @forelse($plot->cultivationActivities as $act)
                                        <tr>
                                            <td class="small text-nowrap">{{ $act->activity_date->format('M d, Y') }}</td>
                                            <td class="small">{{ $act->croppingCycle?->cycle_code }}</td>
                                            <td class="small"><span class="badge bg-primary-soft">{{ $act->activityTypeLabel() }}</span></td>
                                            <td class="small">{{ $act->responsible_person }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center py-3 text-muted small">No cultivation activities recorded yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="plot-inp-pane" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0">
                                <thead><tr><th>Date</th><th>Cycle</th><th>Input</th><th class="text-end">Qty</th><th class="text-end">Total</th></tr></thead>
                                <tbody>
                                    @forelse($plot->agriculturalInputs as $inp)
                                        <tr>
                                            <td class="small text-nowrap">{{ $inp->date_used->format('M d, Y') }}</td>
                                            <td class="small">{{ $inp->croppingCycle?->cycle_code }}</td>
                                            <td class="small fw-medium">{{ $inp->input_name }}</td>
                                            <td class="text-end small">{{ \App\Models\AgriculturalInput::formatDecimal($inp->quantity) }} {{ $inp->unit }}</td>
                                            <td class="text-end small fw-semibold">PHP {{ number_format((float) $inp->total_cost, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center py-3 text-muted small">No agricultural inputs recorded yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="plot-exp-pane" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0">
                                <thead><tr><th>Date</th><th>Cycle</th><th>Category</th><th>Description</th><th class="text-end">Amount</th></tr></thead>
                                <tbody>
                                    @forelse($plot->productionExpenses as $exp)
                                        <tr>
                                            <td class="small text-nowrap">{{ $exp->expense_date->format('M d, Y') }}</td>
                                            <td class="small">{{ $exp->croppingCycle?->cycle_code }}</td>
                                            <td class="small">{{ $exp->categoryLabel() }}</td>
                                            <td class="small">{{ $exp->description }}</td>
                                            <td class="text-end small fw-semibold">PHP {{ number_format((float) $exp->amount, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center py-3 text-muted small">No production expenses recorded yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="plot-harv-pane" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0">
                                <thead><tr><th>Date</th><th>Cycle</th><th class="text-end">Recorded</th><th class="text-end">Base (kg)</th></tr></thead>
                                <tbody>
                                    @forelse($plot->harvestRecords as $harv)
                                        <tr>
                                            <td class="small text-nowrap">{{ $harv->harvest_date->format('M d, Y') }}</td>
                                            <td class="small">{{ $harv->croppingCycle?->cycle_code }}</td>
                                            <td class="text-end small">{{ \App\Models\HarvestRecord::formatDecimal($harv->quantity) }} {{ $harv->unit }}</td>
                                            <td class="text-end small fw-semibold text-success">{{ number_format((float) $harv->quantity_kg, 1) }} kg</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center py-3 text-muted small">No harvest records logged yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

