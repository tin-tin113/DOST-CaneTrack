@extends('layouts.app')

@section('title', $managedUser->name)
@section('page_title', 'User Account Details')

@section('content')
    <div class="ct-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>{{ $managedUser->name }}</span>
            <a href="{{ route('users.edit', $managedUser) }}" class="btn btn-sm btn-primary">Edit User</a>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted">Email</dt>
                <dd class="col-sm-8">{{ $managedUser->email }}</dd>

                <dt class="col-sm-4 text-muted">Phone</dt>
                <dd class="col-sm-8">{{ $managedUser->phone ?: '—' }}</dd>

                <dt class="col-sm-4 text-muted">Role</dt>
                <dd class="col-sm-8">{{ $managedUser->roleLabel() }}</dd>

                <dt class="col-sm-4 text-muted">Status</dt>
                <dd class="col-sm-8">{{ $managedUser->is_active ? 'Active' : 'Inactive' }}</dd>

                <dt class="col-sm-4 text-muted">Assigned Farms</dt>
                <dd class="col-sm-8">
                    @if($managedUser->isAdmin())
                        All Farms (Administrator)
                    @elseif($managedUser->assignedFarms->isEmpty())
                        None assigned
                    @else
                        @foreach($managedUser->assignedFarms as $farm)
                            <div class="mb-1">{{ $farm->farm_code }} &mdash; {{ $farm->name }}</div>
                        @endforeach
                    @endif
                </dd>
            </dl>
        </div>
    </div>
@endsection

