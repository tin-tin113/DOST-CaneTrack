@extends('layouts.app')

@section('title', $farm->name)
@section('page_title', $farm->name)
@section('page_subtitle', $farm->farm_code . ' — ' . $farm->location)

@section('content')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ route('farms.index') }}" class="text-decoration-none">Farms &amp; Plots</a></li>
            @if($farm->farmer)
                <li class="breadcrumb-item"><a href="{{ route('farmers.show', $farm->farmer) }}" class="text-decoration-none">{{ $farm->farmer->full_name }}</a></li>
            @endif
            <li class="breadcrumb-item active" aria-current="page">{{ $farm->farm_code }}</li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="ct-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Farm Overview</span>
                    <span class="badge {{ $farm->status === 'active' ? 'badge-soft-success' : 'badge-soft-secondary' }}">
                        {{ $farm->statusLabel() }}
                    </span>
                </div>
                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-muted">Farm ID</dt>
                        <dd class="col-7 fw-semibold">{{ $farm->farm_code }}</dd>

                        <dt class="col-5 text-muted">Farmer</dt>
                        <dd class="col-7">
                            <a href="{{ route('farmers.show', $farm->farmer) }}" class="text-decoration-none">{{ $farm->farmer?->full_name }}</a>
                        </dd>

                        <dt class="col-5 text-muted">Location</dt>
                        <dd class="col-7">{{ $farm->location }}</dd>

                        <dt class="col-5 text-muted">Total Area</dt>
                        <dd class="col-7">{{ $farm->total_area_hectares ? number_format((float) $farm->total_area_hectares, 2) . ' ha' : '—' }}</dd>

                        <dt class="col-5 text-muted">Recordkeepers</dt>
                        <dd class="col-7">
                            @forelse($farm->assignedUsers as $rk)
                                <span class="badge badge-soft-info d-inline-block mb-1">{{ $rk->name }}</span>
                            @empty
                                <span class="text-muted">None assigned</span>
                            @endforelse
                        </dd>

                        <dt class="col-5 text-muted">Notes</dt>
                        <dd class="col-7">{{ $farm->notes ?: '—' }}</dd>
                    </dl>

                    <div class="d-flex gap-2 mt-4">
                        @can('update', $farm)
                            <a href="{{ route('farms.edit', $farm) }}" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-pencil me-1"></i>Edit Farm</a>
                        @endcan
                        <a href="{{ route('farms.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="ct-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Farm Plots ({{ $farm->plots->count() }})</span>
                    @can('create', \App\Models\FarmPlot::class)
                        <a href="{{ route('farm-plots.create', ['farm_id' => $farm->id]) }}" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus-lg me-1"></i>Add Plot
                        </a>
                    @endcan
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Plot ID</th>
                                <th>Plot Name</th>
                                <th>Area (ha)</th>
                                <th>Variety</th>
                                <th>Cycles</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($farm->plots as $plot)
                                <tr>
                                    <td class="fw-semibold text-primary-ct">{{ $plot->plot_code }}</td>
                                    <td><a href="{{ route('farm-plots.show', $plot) }}" class="text-decoration-none fw-medium text-dark">{{ $plot->name }}</a></td>
                                    <td>{{ number_format((float) $plot->area_hectares, 2) }} ha</td>
                                    <td class="small">{{ $plot->sugarcane_variety ?: '—' }}</td>
                                    <td>{{ $plot->croppingCycles->count() }}</td>
                                    <td><span class="badge {{ $plot->statusBadgeClass() }}">{{ $plot->statusLabel() }}</span></td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('farm-plots.show', $plot) }}" class="btn btn-sm btn-outline-secondary" title="View" aria-label="View plot {{ $plot->name }}"><i class="bi bi-eye"></i></a>
                                        @can('update', $plot)
                                            <a href="{{ route('farm-plots.edit', $plot) }}" class="btn btn-sm btn-outline-primary" title="Edit" aria-label="Edit plot {{ $plot->name }}"><i class="bi bi-pencil"></i></a>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No plots registered under this farm yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

