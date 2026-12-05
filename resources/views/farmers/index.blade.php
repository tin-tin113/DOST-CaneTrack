@extends('layouts.app')

@section('title', 'Farmers')
@section('page_title', 'Farmer Management')
@section('page_subtitle', 'Registered small-scale sugarcane farmers and associated farms')

@section('content')
    <div class="ct-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('farmers.index') }}" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label for="search" class="form-label small fw-medium">Search Farmer</label>
                    <input type="text" id="search" name="search" value="{{ $filters['search'] }}" class="form-control" placeholder="Name, Farmer ID, Barangay, or Contact...">
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label small fw-medium">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All Statuses</option>
                        @foreach(\App\Models\Farmer::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-search me-1"></i>Search</button>
                    <a href="{{ route('farmers.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="ct-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Registered Farmers ({{ $farmers->total() }})</span>
            @can('create', \App\Models\Farmer::class)
                <a href="{{ route('farmers.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-person-plus-fill me-1"></i>Register Farmer
                </a>
            @endcan
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Farmer ID</th>
                        <th>Full Name</th>
                        <th>Contact</th>
                        <th>Address / Barangay</th>
                        <th>Registered</th>
                        <th>Farms / Plots</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($farmers as $farmer)
                        <tr>
                            <td class="fw-semibold text-primary-ct text-nowrap">{{ $farmer->farmer_code }}</td>
                            <td class="fw-medium">
                                <a href="{{ route('farmers.show', $farmer) }}" class="text-decoration-none text-dark">{{ $farmer->full_name }}</a>
                            </td>
                            <td class="small text-nowrap">{{ $farmer->contact_number ?: '—' }}</td>
                            <td class="small">{{ $farmer->address_barangay ?: '—' }}</td>
                            <td class="small text-nowrap">{{ $farmer->registration_date->format('M d, Y') }}</td>
                            <td class="small text-nowrap">{{ $farmer->farms_count }} farm(s) / {{ $farmer->plots_count }} plot(s)</td>
                            <td>
                                <span class="badge {{ $farmer->status === 'active' ? 'badge-soft-success' : 'badge-soft-secondary' }}">
                                    {{ $farmer->statusLabel() }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('farmers.show', $farmer) }}" class="btn btn-sm btn-outline-secondary" title="View Profile" aria-label="View farmer {{ $farmer->full_name }}">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @can('update', $farmer)
                                    <a href="{{ route('farmers.edit', $farmer) }}" class="btn btn-sm btn-outline-primary" title="Edit" aria-label="Edit farmer {{ $farmer->full_name }}">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @endcan
                                @can('delete', $farmer)
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-delete-url="{{ route('farmers.destroy', $farmer) }}" data-delete-label="farmer {{ $farmer->full_name }}" title="Delete" aria-label="Delete farmer {{ $farmer->full_name }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-people fs-2 d-block mb-2 opacity-50"></i>
                                No farmers found matching your criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($farmers->hasPages())
            <div class="card-footer bg-white">{{ $farmers->links() }}</div>
        @endif
    </div>
@endsection

