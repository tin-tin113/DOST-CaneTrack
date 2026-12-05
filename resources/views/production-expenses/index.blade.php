@extends('layouts.app')

@section('title', 'Production Expenses')
@section('page_title', 'Production Expense Monitoring')
@section('page_subtitle', 'Track direct farm production expenses while preventing double-counting of agricultural inputs')

@section('content')
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="ct-kpi-card">
                <div class="ct-kpi-label">Direct Production Expenses</div>
                <div class="ct-kpi-value mt-1">PHP {{ number_format((float) $summary['direct_expenses'], 2) }}</div>
                <div class="small text-muted mt-1">Labor, land prep, hauling, &amp; direct costs</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ct-kpi-card">
                <div class="ct-kpi-label">Agricultural Input Costs</div>
                <div class="ct-kpi-value mt-1">PHP {{ number_format((float) $summary['agricultural_input_costs'], 2) }}</div>
                <div class="small text-muted mt-1">Auto-imported from Agricultural Inputs module</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ct-kpi-card border-success">
                <div class="ct-kpi-label text-primary-ct">Combined Total (No Double-Counting)</div>
                <div class="ct-kpi-value text-primary-ct mt-1">PHP {{ number_format((float) $summary['total_recorded_expenses'], 2) }}</div>
                <div class="small text-muted mt-1">
                    Direct + Input Costs
                    @if((float) $summary['linked_expense_records_total'] > 0)
                        (PHP {{ number_format((float) $summary['linked_expense_records_total'], 2) }} linked receipts excluded from sum)
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="alert alert-light border small mb-4">
        <i class="bi bi-shield-check text-primary-ct me-1"></i>
        <strong>Anti-Double-Counting Rule:</strong> Costs already entered in <em>Agricultural Inputs</em> are automatically included in the combined total above. Record direct operational costs here (such as labor, tractor rental, and hauling), or optionally link a receipt to an existing input record so it is tracked for reference without being counted twice.
    </div>

    <div class="ct-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('production-expenses.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="search" class="form-label small fw-medium">{{ __('canetrack.actions.search') }}</label>
                    <input type="text" id="search" name="search" value="{{ $filters['search'] }}" class="form-control form-control-sm" placeholder="Description or remarks...">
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
                    <label for="category" class="form-label small fw-medium">Category</label>
                    <select id="category" name="category" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach(\App\Models\ProductionExpense::localizedCategories() as $key => $label)
                            <option value="{{ $key }}" @selected($filters['category'] === $key)>{{ $label }}</option>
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
                    <a href="{{ route('production-expenses.index') }}" class="btn btn-outline-secondary btn-sm" title="{{ __('canetrack.actions.reset') }}" aria-label="{{ __('canetrack.actions.reset') }}"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="ct-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Recorded Expense Entries ({{ $expenses->total() }})</span>
            @can('create', \App\Models\ProductionExpense::class)
                <a href="{{ route('production-expenses.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Add Expense
                </a>
            @endcan
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Plot / Cycle</th>
                        <th>Category</th>
                        <th>Description &amp; Source</th>
                        <th class="text-end">Amount (PHP)</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $expense)
                        <tr>
                            <td class="text-nowrap small">{{ $expense->expense_date->format('M d, Y') }}</td>
                            <td class="small">
                                <div class="fw-medium">{{ $expense->farmPlot?->plot_code }} — {{ $expense->farmPlot?->name }}</div>
                                <div class="text-muted">{{ $expense->croppingCycle?->cycle_code }}</div>
                            </td>
                            <td><span class="badge badge-soft-secondary">{{ $expense->categoryLabel() }}</span></td>
                            <td class="small">
                                <div class="fw-medium">{{ $expense->description }}</div>
                                @if($expense->isLinkedToInput())
                                    <span class="badge badge-soft-warning">Linked to Input #{{ $expense->agricultural_input_id }} (Excluded from Sum)</span>
                                @else
                                    <span class="badge badge-soft-success">Direct Operational Expense</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap fw-semibold">PHP {{ number_format((float) $expense->amount, 2) }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('production-expenses.show', $expense) }}" class="btn btn-sm btn-outline-secondary" title="View" aria-label="View expense"><i class="bi bi-eye"></i></a>
                                @can('update', $expense)
                                    <a href="{{ route('production-expenses.edit', $expense) }}" class="btn btn-sm btn-outline-primary" title="Edit" aria-label="Edit expense"><i class="bi bi-pencil"></i></a>
                                @endcan
                                @can('delete', $expense)
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-delete-url="{{ route('production-expenses.destroy', $expense) }}" data-delete-label="this expense entry" title="Delete" aria-label="Delete expense"><i class="bi bi-trash"></i></button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-5 text-muted">No production expense records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($expenses->hasPages())
            <div class="card-footer bg-white">{{ $expenses->links() }}</div>
        @endif
    </div>
@endsection

