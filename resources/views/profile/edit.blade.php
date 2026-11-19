@extends('layouts.app')

@section('title', 'My Profile')
@section('page_title', 'My Profile')
@section('page_subtitle', 'Manage your account information and password')

@section('content')
    <div class="row g-4 align-items-stretch">
        <div class="col-lg-6">
            <div class="ct-card h-100 d-flex flex-column">
                <div class="card-header">Account Details</div>
                <div class="card-body d-flex flex-column flex-grow-1">
                    <form method="POST" action="{{ route('profile.update') }}" class="d-flex flex-column flex-grow-1">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="name" class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-medium">Email Address <span class="text-danger">*</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label fw-medium">Contact Number</label>
                            <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror" placeholder="09XX-XXX-XXXX">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-medium">Assigned Role</label>
                            <div>
                                <span class="badge bg-primary-soft px-3 py-2">{{ $user->roleLabel() }}</span>
                                <span class="badge {{ $user->is_active ? 'badge-soft-success' : 'badge-soft-danger' }} px-3 py-2 ms-1">
                                    {{ $user->is_active ? 'Active Account' : 'Inactive' }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-auto">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>Save Profile Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="ct-card h-100 d-flex flex-column">
                <div class="card-header">Change Password</div>
                <div class="card-body d-flex flex-column flex-grow-1">
                    <form method="POST" action="{{ route('profile.password') }}" class="d-flex flex-column flex-grow-1">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="current_password" class="form-label fw-medium">Current Password <span class="text-danger">*</span></label>
                            <input type="password" id="current_password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-medium">New Password <span class="text-danger">*</span></label>
                            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                            <div class="form-text">Minimum of 8 characters.</div>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label fw-medium">Confirm New Password <span class="text-danger">*</span></label>
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
                        </div>

                        <div class="mt-auto">
                            <button type="submit" class="btn btn-outline-primary">
                                <i class="bi bi-key me-1"></i>Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @if($user->isRecordkeeper())
            <div class="col-12">
                <div class="ct-card">
                    <div class="card-header">My Assigned Farms</div>
                    <div class="card-body">
                        @forelse($user->assignedFarms as $farm)
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <div>
                                    <div class="fw-semibold">{{ $farm->name }}</div>
                                    <div class="small text-muted">{{ $farm->farm_code }} &middot; {{ $farm->location }}</div>
                                </div>
                                <a href="{{ route('farms.show', $farm) }}" class="btn btn-sm btn-outline-secondary">View</a>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">No farms are currently assigned to your account.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

