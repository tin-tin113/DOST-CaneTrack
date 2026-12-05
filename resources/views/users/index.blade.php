@extends('layouts.app')

@section('title', 'User Management')
@section('page_title', 'User Management')
@section('page_subtitle', 'Create, activate, deactivate, and assign farm access for authorized users')

@section('content')
    <div class="ct-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('users.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="search" class="form-label small fw-medium">Search Name or Email</label>
                    <input type="text" id="search" name="search" value="{{ $filters['search'] }}" class="form-control" placeholder="Search users...">
                </div>
                <div class="col-md-3">
                    <label for="role" class="form-label small fw-medium">Role</label>
                    <select id="role" name="role" class="form-select">
                        <option value="">All Roles</option>
                        @foreach(\App\Models\User::ROLES as $key => $label)
                            <option value="{{ $key }}" @selected($filters['role'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="status" class="form-label small fw-medium">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="active" @selected($filters['status'] === 'active')>Active</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="ct-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Authorized Accounts ({{ $users->total() }})</span>
            <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-person-plus-fill me-1"></i>New User Account
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email / Phone</th>
                        <th>Role</th>
                        <th>Assigned Farms</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $managedUser)
                        <tr>
                            <td class="fw-semibold">{{ $managedUser->name }}</td>
                            <td class="small">
                                <div>{{ $managedUser->email }}</div>
                                <div class="text-muted">{{ $managedUser->phone ?: '—' }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $managedUser->isAdmin() ? 'bg-primary-soft' : 'badge-soft-info' }}">
                                    {{ $managedUser->roleLabel() }}
                                </span>
                            </td>
                            <td class="small">
                                @if($managedUser->isAdmin())
                                    <span class="text-muted">All Farms (Admin)</span>
                                @elseif($managedUser->assignedFarms->isEmpty())
                                    <span class="text-warning-emphasis">None assigned</span>
                                @else
                                    @foreach($managedUser->assignedFarms as $farm)
                                        <span class="badge badge-soft-secondary me-1 mb-1">{{ $farm->farm_code }}</span>
                                    @endforeach
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $managedUser->is_active ? 'badge-soft-success' : 'badge-soft-danger' }}">
                                    {{ $managedUser->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('users.show', $managedUser) }}" class="btn btn-sm btn-outline-secondary" title="View" aria-label="View user {{ $managedUser->name }}">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="{{ route('users.edit', $managedUser) }}" class="btn btn-sm btn-outline-primary" title="Edit" aria-label="Edit user {{ $managedUser->name }}">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                @if(auth()->id() !== $managedUser->id)
                                    <form method="POST" action="{{ route('users.toggle-status', $managedUser) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $managedUser->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}" title="{{ $managedUser->is_active ? 'Deactivate' : 'Activate' }}" aria-label="{{ $managedUser->is_active ? 'Deactivate' : 'Activate' }} user {{ $managedUser->name }}">
                                            <i class="bi {{ $managedUser->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                        </button>
                                    </form>
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-delete-url="{{ route('users.destroy', $managedUser) }}" data-delete-label="user account {{ $managedUser->name }}" title="Delete" aria-label="Delete user {{ $managedUser->name }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No user accounts matched your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="card-footer bg-white">{{ $users->links() }}</div>
        @endif
    </div>
@endsection

