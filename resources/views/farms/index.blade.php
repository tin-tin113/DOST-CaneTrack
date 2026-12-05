@extends('layouts.app')

@section('title', 'Farms & Plots')
@section('page_title', 'Farms & Plot Management')
@section('page_subtitle', 'Manage registered farms, assigned farmers, text-based locations, and sugarcane plots')

@section('content')
    <!-- Farms Section -->
    <div class="ct-card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-house-door text-primary-ct me-2"></i>Registered Farms ({{ $farms->total() }})</span>
            @can('create', \App\Models\Farm::class)
                <a href="{{ route('farms.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Register Farm
                </a>
            @endcan
        </div>
        <div class="card-body border-bottom bg-light bg-opacity-50 py-3">
            <form method="GET" action="{{ route('farms.index') }}" class="row g-2 align-items-end">
                <input type="hidden" name="plot_search" value="{{ $filters['plotSearch'] }}">
                <input type="hidden" name="farm_id" value="{{ $filters['farmId'] }}">
                <input type="hidden" name="plot_status" value="{{ $filters['plotStatus'] }}">
                <div class="col-md-4">
                    <label for="search" class="form-label small fw-medium">Search Farm</label>
                    <input type="text" id="search" name="search" value="{{ $filters['search'] }}" class="form-control form-control-sm" placeholder="Farm code, name, or location...">
                </div>
                <div class="col-md-3">
                    <label for="farmer_id" class="form-label small fw-medium">Assigned Farmer</label>
                    <select id="farmer_id" name="farmer_id" class="form-select form-select-sm">
                        <option value="">All Farmers</option>
                        @foreach($farmers as $farmer)
                            <option value="{{ $farmer->id }}" @selected($filters['farmerId'] == $farmer->id)>{{ $farmer->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="status" class="form-label small fw-medium">Status</label>
                    <select id="status" name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach(\App\Models\Farm::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter Farms</button>
                    <a href="{{ route('farms.index', array_filter(['plot_search' => $filters['plotSearch'], 'farm_id' => $filters['farmId'], 'plot_status' => $filters['plotStatus']])) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Farm ID</th>
                        <th>Farm Name</th>
                        <th>Assigned Farmer</th>
                        <th>Location</th>
                        <th>Area</th>
                        <th>Plots</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($farms as $farm)
                        <tr>
                            <td class="fw-semibold text-primary-ct text-nowrap">{{ $farm->farm_code }}</td>
                            <td class="fw-medium">
                                <a href="{{ route('farms.show', $farm) }}" class="text-decoration-none text-dark">{{ $farm->name }}</a>
                            </td>
                            <td class="small">{{ $farm->farmer?->full_name }}</td>
                            <td class="small">{{ $farm->location }}</td>
                            <td class="small text-nowrap">{{ $farm->total_area_hectares ? number_format((float) $farm->total_area_hectares, 2) . ' ha' : '—' }}</td>
                            <td class="small">{{ $farm->plots_count }}</td>
                            <td>
                                <span class="badge {{ $farm->status === 'active' ? 'badge-soft-success' : 'badge-soft-secondary' }}">
                                    {{ $farm->statusLabel() }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('farms.show', $farm) }}" class="btn btn-sm btn-outline-secondary" title="View" aria-label="View farm {{ $farm->name }}"><i class="bi bi-eye"></i></a>
                                @can('update', $farm)
                                    <a href="{{ route('farms.edit', $farm) }}" class="btn btn-sm btn-outline-primary" title="Edit" aria-label="Edit farm {{ $farm->name }}"><i class="bi bi-pencil"></i></a>
                                @endcan
                                @can('delete', $farm)
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-delete-url="{{ route('farms.destroy', $farm) }}" data-delete-label="farm {{ $farm->name }}" title="Delete" aria-label="Delete farm {{ $farm->name }}"><i class="bi bi-trash"></i></button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No farms found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($farms->hasPages())
            <div class="card-footer bg-white">{{ $farms->links() }}</div>
        @endif
    </div>

    <!-- Farm Plots Section -->
    <div class="ct-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-grid-1x2 text-primary-ct me-2"></i>Farm Plots ({{ $plots->total() }})</span>
            @can('create', \App\Models\FarmPlot::class)
                <a href="{{ route('farm-plots.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Register Plot
                </a>
            @endcan
        </div>
        <div class="card-body border-bottom bg-light bg-opacity-50 py-3">
            <form method="GET" action="{{ route('farms.index') }}" class="row g-2 align-items-end">
                <input type="hidden" name="search" value="{{ $filters['search'] }}">
                <input type="hidden" name="farmer_id" value="{{ $filters['farmerId'] }}">
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
                <div class="col-md-4">
                    <label for="plot_search" class="form-label small fw-medium">Search Plot</label>
                    <input type="text" id="plot_search" name="plot_search" value="{{ $filters['plotSearch'] }}" class="form-control form-control-sm" placeholder="Plot code, name, or sugarcane variety...">
                </div>
                <div class="col-md-3">
                    <label for="farm_id" class="form-label small fw-medium">Farm</label>
                    <select id="farm_id" name="farm_id" class="form-select form-select-sm">
                        <option value="">All Farms</option>
                        @foreach($allAccessibleFarms as $farm)
                            <option value="{{ $farm->id }}" @selected($filters['farmId'] == $farm->id)>{{ $farm->farm_code }} — {{ $farm->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="plot_status" class="form-label small fw-medium">Plot Status</label>
                    <select id="plot_status" name="plot_status" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach(\App\Models\FarmPlot::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($filters['plotStatus'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter Plots</button>
                    <a href="{{ route('farms.index', array_filter(['search' => $filters['search'], 'farmer_id' => $filters['farmerId'], 'status' => $filters['status']])) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Plot ID</th>
                        <th>Plot Name</th>
                        <th>Farm &amp; Farmer</th>
                        <th>Area (ha)</th>
                        <th>Sugarcane Variety</th>
                        <th>Cycles</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($plots as $plot)
                        <tr>
                            <td class="fw-semibold text-primary-ct text-nowrap">{{ $plot->plot_code }}</td>
                            <td class="fw-medium">
                                <a href="{{ route('farm-plots.show', $plot) }}" class="text-decoration-none text-dark">{{ $plot->name }}</a>
                            </td>
                            <td class="small">
                                <div>{{ $plot->farm?->name }}</div>
                                <div class="text-muted">{{ $plot->farm?->farmer?->full_name }}</div>
                            </td>
                            <td class="small text-nowrap">{{ number_format((float) $plot->area_hectares, 2) }} ha</td>
                            <td class="small">{{ $plot->sugarcane_variety ?: '—' }}</td>
                            <td class="small">{{ $plot->cropping_cycles_count }}</td>
                            <td>
                                <span class="badge {{ $plot->status === 'active' ? 'badge-soft-success' : ($plot->status === 'fallow' ? 'badge-soft-warning' : 'badge-soft-secondary') }}">
                                    {{ $plot->statusLabel() }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('farm-plots.show', $plot) }}" class="btn btn-sm btn-outline-secondary" title="View Details" aria-label="View plot {{ $plot->name }}"><i class="bi bi-eye"></i></a>
                                @can('update', $plot)
                                    <a href="{{ route('farm-plots.edit', $plot) }}" class="btn btn-sm btn-outline-primary" title="Edit" aria-label="Edit plot {{ $plot->name }}"><i class="bi bi-pencil"></i></a>
                                @endcan
                                @can('delete', $plot)
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-delete-url="{{ route('farm-plots.destroy', $plot) }}" data-delete-label="plot {{ $plot->name }}" title="Delete" aria-label="Delete plot {{ $plot->name }}"><i class="bi bi-trash"></i></button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No farm plots found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($plots->hasPages())
            <div class="card-footer bg-white">{{ $plots->links() }}</div>
        @endif
    </div>
@endsection

