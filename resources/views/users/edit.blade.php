@extends('layouts.app')

@section('title', 'Edit User Account')
@section('page_title', 'Edit User Account')
@section('page_subtitle', $managedUser->name)

@section('content')
<div class="ct-card">
    <div class="card-body">
        <form method="POST" action="{{ route('users.update', $managedUser) }}">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $managedUser->name) }}"
                        class="form-control @error('name') is-invalid @enderror" required>
                    @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label for="email" class="form-label fw-medium">Email Address <span
                            class="text-danger">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email', $managedUser->email) }}"
                        class="form-control @error('email') is-invalid @enderror" required>
                    @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label for="phone" class="form-label fw-medium">Contact Number</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $managedUser->phone) }}"
                        class="form-control @error('phone') is-invalid @enderror">
                    @error('phone')
                    <div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label for="user_role_select" class="form-label fw-medium">Role <span
                            class="text-danger">*</span></label>
                    <select id="user_role_select" name="role" class="form-select @error('role') is-invalid @enderror"
                        required>
                        @foreach(\App\Models\User::ROLES as $key => $label)
                            <option value="{{ $key }}" @selected(old('role', $managedUser->role) === $key)>{{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('role')
                    <div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label for="is_active" class="form-label fw-medium">Account Status</label>
                    <select id="is_active" name="is_active"
                        class="form-select @error('is_active') is-invalid @enderror">
                        <option value="1" @selected((string) old('is_active', $managedUser->is_active ? '1' : '0') === '1')>Active</option>
                        <option value="0" @selected((string) old('is_active', $managedUser->is_active ? '1' : '0') === '0')>Inactive</option>
                    </select>
                    @error('is_active')
                    <div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label for="password" class="form-label fw-medium">New Password (optional)</label>
                    <input type="password" id="password" name="password"
                        class="form-control @error('password') is-invalid @enderror">
                    <div class="form-text">Leave blank to keep existing password.</div>
                    @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label for="password_confirmation" class="form-label fw-medium">Confirm New Password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control">
                </div>

                <div id="assigned_farms_wrapper" class="col-12 mt-3">
                    <label class="form-label fw-medium">Assign Authorized Farms (for Farm Recordkeeper)</label>
                    <div class="border rounded p-3 bg-light">
                        @php($selectedFarms = old('farm_ids', $assignedFarmIds))
                        @forelse($farms as $farm)
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" name="farm_ids[]" value="{{ $farm->id }}"
                                    id="farm_{{ $farm->id }}" @checked(in_array($farm->id, $selectedFarms))>
                                <label class="form-check-label" for="farm_{{ $farm->id }}">
                                    <strong>{{ $farm->farm_code }}</strong> &mdash; {{ $farm->name }}
                                    <span class="text-muted small">({{ $farm->farmer?->full_name }})</span>
                                </label>
                            </div>
                        @empty
                            <div class="small text-muted">No farms registered yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Update Account</button>
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection