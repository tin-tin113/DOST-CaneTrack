@extends('layouts.app')

@section('title', 'Agricultural Inputs')
@section('page_title', 'Agricultural Input Monitoring')
@section('page_subtitle', 'Track fertilizers, planting materials, chemicals, and auto-calculated input costs')

@section('content')
    <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="small">
            <i class="bi bi-calculator text-primary-ct me-1"></i>
            <strong>Automatic Cost Calculation:</strong> <code>Total Input Cost = Quantity &times; Unit Cost</code> is computed on the server using decimal currency arithmetic and included automatically in Total Production Expenses.
        </div>
        <div class="fw-bold text-primary-ct">Filtered Total: PHP {{ number_format((float) $filteredTotalCost, 2) }}</div>
    </div>

    <div class="ct-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('agricultural-inputs.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="search" class="form-label small fw-medium">{{ __('canetrack.actions.search') }}</label>
                    <input type="text" id="search" name="search" value="{{ $filters['search'] }}" class="form-control form-control-sm" placeholder="Input name or remarks...">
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
                    <label for="input_category" class="form-label small fw-medium">Category</label>
                    <select id="input_category" name="input_category" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach(\App\Models\AgriculturalInput::localizedCategories() as $key => $label)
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
                    <a href="{{ route('agricultural-inputs.index') }}" class="btn btn-outline-secondary btn-sm" title="{{ __('canetrack.actions.reset') }}" aria-label="{{ __('canetrack.actions.reset') }}"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="ct-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Agricultural Inputs ({{ $inputs->total() }})</span>
            @can('create', \App\Models\AgriculturalInput::class)
                <a href="{{ route('agricultural-inputs.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Record Input
                </a>
            @endcan
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Date Used</th>
                        <th>Plot / Cycle</th>
                        <th>Input Name &amp; Category</th>
                        <th class="text-end">Quantity</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Total Cost</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($inputs as $input)
                        <tr>
                            <td class="text-nowrap small">{{ $input->date_used->format('M d, Y') }}</td>
                            <td class="small">
                                <div class="fw-medium">{{ $input->farmPlot?->plot_code }} — {{ $input->farmPlot?->name }}</div>
                                <div class="text-muted">{{ $input->croppingCycle?->cycle_code }}</div>
                            </td>
                            <td>
                                <div class="fw-medium">{{ $input->input_name }}</div>
                                <span class="badge badge-soft-warning">{{ $input->categoryLabel() }}</span>
                            </td>
                            <td class="text-end text-nowrap small">{{ \App\Models\AgriculturalInput::formatDecimal($input->quantity) }} {{ $input->unit }}</td>
                            <td class="text-end text-nowrap small">PHP {{ number_format((float) $input->unit_cost, 2) }}</td>
                            <td class="text-end text-nowrap fw-semibold text-primary-ct">PHP {{ number_format((float) $input->total_cost, 2) }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('agricultural-inputs.show', $input) }}" class="btn btn-sm btn-outline-secondary" title="View" aria-label="View input"><i class="bi bi-eye"></i></a>
                                @can('update', $input)
                                    <a href="{{ route('agricultural-inputs.edit', $input) }}" class="btn btn-sm btn-outline-primary" title="Edit" aria-label="Edit input"><i class="bi bi-pencil"></i></a>
                                @endcan
                                @can('delete', $input)
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-delete-url="{{ route('agricultural-inputs.destroy', $input) }}" data-delete-label="input record {{ $input->input_name }}" title="Delete" aria-label="Delete input"><i class="bi bi-trash"></i></button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-5 text-muted">No agricultural input records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($inputs->hasPages())
            <div class="card-footer bg-white">{{ $inputs->links() }}</div>
        @endif
    </div>
@endsection

