@extends('layouts.app')

@section('title', 'Cropping Cycles')
@section('page_title', 'Cropping Cycle Management')
@section('page_subtitle', 'Track planned, active, harvested, and historical closed sugarcane cropping cycles')

@section('content')
    <div class="ct-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('cropping-cycles.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="search" class="form-label small fw-medium">Search Cycle</label>
                    <input type="text" id="search" name="search" value="{{ $filters['search'] }}" class="form-control" placeholder="Cycle code, name, or crop type...">
                </div>
                <div class="col-md-3">
                    <label for="farm_plot_id" class="form-label small fw-medium">Farm Plot</label>
                    <select id="farm_plot_id" name="farm_plot_id" class="form-select">
                        <option value="">All Plots</option>
                        @foreach($plots as $plot)
                            <option value="{{ $plot->id }}" @selected($filters['plotId'] == $plot->id)>{{ $plot->plot_code }} — {{ $plot->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="status" class="form-label small fw-medium">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All Statuses</option>
                        @foreach(\App\Models\CroppingCycle::localizedStatuses() as $key => $label)
                            <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('cropping-cycles.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="ct-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Cropping Cycles ({{ $cycles->total() }})</span>
            @can('create', \App\Models\CroppingCycle::class)
                <a href="{{ route('cropping-cycles.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>New Cropping Cycle
                </a>
            @endcan
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Cycle Code</th>
                        <th>Cycle Name &amp; Type</th>
                        <th>Farm Plot</th>
                        <th>Planting Date</th>
                        <th>Est. Harvest</th>
                        <th>Records</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cycles as $cycle)
                        @php
                            $badgeClass = match($cycle->status) {
                                'active' => 'badge-soft-success',
                                'planned' => 'badge-soft-info',
                                'harvested' => 'badge-soft-warning',
                                default => 'badge-soft-secondary',
                            };
                        @endphp
                        <tr>
                            <td class="fw-semibold text-primary-ct text-nowrap">{{ $cycle->cycle_code }}</td>
                            <td>
                                <a href="{{ route('cropping-cycles.show', $cycle) }}" class="text-decoration-none fw-medium text-dark">{{ $cycle->cycle_name }}</a>
                                @if($cycle->crop_type)
                                    <div class="small text-muted">{{ $cycle->crop_type }}</div>
                                @endif
                            </td>
                            <td class="small">
                                <div class="fw-medium">{{ $cycle->farmPlot?->plot_code }} — {{ $cycle->farmPlot?->name }}</div>
                                <div class="text-muted">{{ $cycle->farmPlot?->farm?->name }}</div>
                            </td>
                            <td class="small text-nowrap">{{ $cycle->planting_date->format('M d, Y') }}</td>
                            <td class="small text-nowrap">{{ $cycle->expected_harvest_date->format('M d, Y') }}</td>
                            <td class="small text-nowrap">
                                <span title="Activities">{{ $cycle->cultivation_activities_count }} act</span> &middot;
                                <span title="Inputs">{{ $cycle->agricultural_inputs_count }} inp</span> &middot;
                                <span title="Harvests">{{ $cycle->harvest_records_count }} harv</span>
                            </td>
                            <td><span class="badge {{ $badgeClass }}">{{ $cycle->statusLabel() }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('cropping-cycles.show', $cycle) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                                @can('update', $cycle)
                                    <a href="{{ route('cropping-cycles.edit', $cycle) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                @endcan
                                @can('delete', $cycle)
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-delete-url="{{ route('cropping-cycles.destroy', $cycle) }}" data-delete-label="cropping cycle {{ $cycle->cycle_code }}" title="Delete"><i class="bi bi-trash"></i></button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-5 text-muted">No cropping cycles matched your filter criteria.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($cycles->hasPages())
            <div class="card-footer bg-white">{{ $cycles->links() }}</div>
        @endif
    </div>
@endsection

