@extends('layouts.app')

@section('title', $cycle->cycle_code)
@section('page_title', $cycle->cycle_code . ' — ' . $cycle->cycle_name)
@section('page_subtitle', $cycle->farmPlot?->name . ' (' . $cycle->farmPlot?->farm?->name . ')')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="ct-kpi-card">
                <div class="ct-kpi-label">Cycle Status</div>
                <div class="ct-kpi-value mt-1">{{ $cycle->statusLabel() }}</div>
                <div class="small text-muted mt-1">{{ $cycle->crop_type ?: 'Standard' }} &middot; Planted {{ $cycle->planting_date->format('M d, Y') }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="ct-kpi-card">
                <div class="ct-kpi-label">Input Costs</div>
                <div class="ct-kpi-value mt-1">PHP {{ number_format((float) $expenseSummary['agricultural_input_costs'], 2) }}</div>
                <div class="small text-muted mt-1">{{ $cycle->agriculturalInputs->count() }} input record(s)</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="ct-kpi-card">
                <div class="ct-kpi-label">Total Cycle Expenses</div>
                <div class="ct-kpi-value mt-1">PHP {{ number_format((float) $expenseSummary['total_recorded_expenses'], 2) }}</div>
                <div class="small text-muted mt-1">Direct + Inputs (No Duplication)</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="ct-kpi-card">
                <div class="ct-kpi-label">Cycle Harvest Total</div>
                <div class="ct-kpi-value mt-1">{{ number_format((float) $harvestSummary['total_metric_tons'], 2) }} MT</div>
                <div class="small text-muted mt-1">{{ number_format((float) $harvestSummary['total_kg'], 1) }} kg</div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-4">
        @can('update', $cycle)
            <a href="{{ route('cropping-cycles.edit', $cycle) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit Cycle</a>
        @endcan
        <a href="{{ route('cultivation-activities.create', ['farm_plot_id' => $cycle->farm_plot_id, 'cropping_cycle_id' => $cycle->id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Record Activity</a>
        <a href="{{ route('agricultural-inputs.create', ['farm_plot_id' => $cycle->farm_plot_id, 'cropping_cycle_id' => $cycle->id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Record Input</a>
        <a href="{{ route('production-expenses.create', ['farm_plot_id' => $cycle->farm_plot_id, 'cropping_cycle_id' => $cycle->id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Record Expense</a>
        <a href="{{ route('harvest-records.create', ['farm_plot_id' => $cycle->farm_plot_id, 'cropping_cycle_id' => $cycle->id]) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-plus-lg me-1"></i>Record Harvest</a>
        <a href="{{ route('cropping-cycles.index') }}" class="btn btn-outline-secondary btn-sm ms-auto">Back to Cycles</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="ct-card h-100">
                <div class="card-header">Cultivation Activities ({{ $cycle->cultivationActivities->count() }})</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr><th>Date</th><th>Type</th><th>Description</th><th>Responsible</th></tr></thead>
                        <tbody>
                            @forelse($cycle->cultivationActivities as $act)
                                <tr>
                                    <td class="text-nowrap small">{{ $act->activity_date->format('M d, Y') }}</td>
                                    <td><span class="badge bg-primary-soft">{{ $act->activityTypeLabel() }}</span></td>
                                    <td class="small">{{ $act->description }}</td>
                                    <td class="small">{{ $act->responsible_person }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center py-3 text-muted small">No activities recorded for this cycle.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="ct-card h-100">
                <div class="card-header">Harvest Records ({{ $cycle->harvestRecords->count() }})</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr><th>Date</th><th>Recorded</th><th class="text-end">Base (kg)</th><th>Remarks</th></tr></thead>
                        <tbody>
                            @forelse($cycle->harvestRecords as $h)
                                <tr>
                                    <td class="text-nowrap small">{{ $h->harvest_date->format('M d, Y') }}</td>
                                    <td class="small fw-medium">{{ number_format((float) $h->quantity, 2) }} {{ $h->unit }}</td>
                                    <td class="text-end small fw-semibold text-success">{{ number_format((float) $h->quantity_kg, 1) }} kg</td>
                                    <td class="small text-muted">{{ $h->remarks ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center py-3 text-muted small">No harvest records logged for this cycle yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="ct-card h-100">
                <div class="card-header">Agricultural Inputs ({{ $cycle->agriculturalInputs->count() }})</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr><th>Date</th><th>Input</th><th>Qty</th><th class="text-end">Total Cost</th></tr></thead>
                        <tbody>
                            @forelse($cycle->agriculturalInputs as $inp)
                                <tr>
                                    <td class="text-nowrap small">{{ $inp->date_used->format('M d, Y') }}</td>
                                    <td class="small fw-medium">{{ $inp->input_name }}</td>
                                    <td class="small">{{ number_format((float) $inp->quantity, 2) }} {{ $inp->unit }}</td>
                                    <td class="text-end small fw-semibold">PHP {{ number_format((float) $inp->total_cost, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center py-3 text-muted small">No agricultural inputs recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="ct-card h-100">
                <div class="card-header">Direct Production Expenses ({{ $cycle->productionExpenses->count() }})</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr><th>Date</th><th>Category</th><th>Description</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                            @forelse($cycle->productionExpenses as $exp)
                                <tr>
                                    <td class="text-nowrap small">{{ $exp->expense_date->format('M d, Y') }}</td>
                                    <td class="small">{{ $exp->categoryLabel() }}</td>
                                    <td class="small">
                                        {{ $exp->description }}
                                        @if($exp->isLinkedToInput())
                                            <span class="badge badge-soft-warning ms-1">Linked to Input</span>
                                        @endif
                                    </td>
                                    <td class="text-end small fw-semibold">PHP {{ number_format((float) $exp->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center py-3 text-muted small">No direct production expenses recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

