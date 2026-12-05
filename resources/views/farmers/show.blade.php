@extends('layouts.app')

@section('title', $farmer->full_name)
@section('page_title', $farmer->full_name)
@section('page_subtitle', 'Farmer ID: ' . $farmer->farmer_code)

@section('content')
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="ct-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Farmer Profile</span>
                    <span class="badge {{ $farmer->status === 'active' ? 'badge-soft-success' : 'badge-soft-secondary' }}">
                        {{ $farmer->statusLabel() }}
                    </span>
                </div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-5 text-muted">Farmer ID</dt>
                        <dd class="col-7 fw-semibold">{{ $farmer->farmer_code }}</dd>

                        <dt class="col-5 text-muted">Contact</dt>
                        <dd class="col-7">{{ $farmer->contact_number ?: '—' }}</dd>

                        <dt class="col-5 text-muted">Barangay / Address</dt>
                        <dd class="col-7">{{ $farmer->address_barangay ?: '—' }}</dd>

                        <dt class="col-5 text-muted">Registered</dt>
                        <dd class="col-7">{{ $farmer->registration_date->format('M d, Y') }}</dd>

                        <dt class="col-5 text-muted">Notes</dt>
                        <dd class="col-7">{{ $farmer->notes ?: '—' }}</dd>
                    </dl>

                    <div class="d-flex gap-2 mt-4">
                        @can('update', $farmer)
                            <a href="{{ route('farmers.edit', $farmer) }}" class="btn btn-primary btn-sm flex-grow-1">
                                <i class="bi bi-pencil me-1"></i>Edit Profile
                            </a>
                        @endcan
                        <a href="{{ route('farmers.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="ct-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Associated Farms &amp; Plots ({{ $farms->count() }})</span>
                    @can('create', \App\Models\Farm::class)
                        <a href="{{ route('farms.create', ['farmer_id' => $farmer->id]) }}" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus-lg me-1"></i>Add Farm
                        </a>
                    @endcan
                </div>
                <div class="card-body">
                    @forelse($farms as $farm)
                        <div class="border rounded p-3 mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <a href="{{ route('farms.show', $farm) }}" class="fw-bold text-decoration-none text-primary-ct">
                                        {{ $farm->farm_code }} &mdash; {{ $farm->name }}
                                    </a>
                                    <div class="small text-muted"><i class="bi bi-geo-alt me-1"></i>{{ $farm->location }}</div>
                                </div>
                                <span class="badge {{ $farm->status === 'active' ? 'badge-soft-success' : 'badge-soft-secondary' }}">
                                    {{ $farm->statusLabel() }}
                                </span>
                            </div>

                            @if($farm->plots->isNotEmpty())
                                <div class="table-responsive mt-2">
                                    <table class="table table-sm mb-0">
                                        <thead>
                                            <tr>
                                                <th>Plot Code</th>
                                                <th>Plot Name</th>
                                                <th>Area (ha)</th>
                                                <th>Variety</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($farm->plots as $plot)
                                                <tr>
                                                    <td><a href="{{ route('farm-plots.show', $plot) }}" class="text-decoration-none fw-medium">{{ $plot->plot_code }}</a></td>
                                                    <td>{{ $plot->name }}</td>
                                                    <td>{{ number_format((float) $plot->area_hectares, 2) }} ha</td>
                                                    <td>{{ $plot->sugarcane_variety ?: '—' }}</td>
                                                    <td><span class="badge {{ $plot->statusBadgeClass() }}">{{ $plot->statusLabel() }}</span></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <p class="small text-muted mb-0">No plots registered under this farm yet.</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted text-center py-4 mb-0">No farms associated with this farmer yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

