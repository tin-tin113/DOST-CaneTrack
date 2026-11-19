@extends('layouts.app')

@section('title', 'Create User Account')
@section('page_title', 'Create User Account')
@section('page_subtitle', 'Add an administrator or farm recordkeeper account')

@section('content')
    <div class="ct-card">
        <div class="card-body">
            <form method="POST" action="{{ route('users.store') }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label fw-medium">Email Address <span class="text-danger">*</span></label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="phone" class="form-label fw-medium">Contact Number</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="user_role_select" class="form-label fw-medium">Role <span class="text-danger">*</span></label>
                        <select id="user_role_select" name="role" class="form-select @error('role') is-invalid @enderror" required>
                            @foreach(\App\Models\User::ROLES as $key => $label)
                                <option value="{{ $key }}" @selected(old('role', \App\Models\User::ROLE_RECORDKEEPER) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="is_active" class="form-label fw-medium">Account Status</label>
                        <select id="is_active" name="is_active" class="form-select">
                            <option value="1" @selected(old('is_active', '1') == '1')>Active</option>
                            <option value="0" @selected(old('is_active') === '0')>Inactive</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label fw-medium">Password <span class="text-danger">*</span></label>
                        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                        <div class="form-text">Minimum 8 characters.</div>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label fw-medium">Confirm Password <span class="text-danger">*</span></label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
                    </div>

                    <div id="assigned_farms_wrapper" class="col-12 mt-3">
                        <label class="form-label fw-medium">Assign Authorized Farms (for Farm Recordkeeper)</label>
                        <div class="border rounded p-3 bg-light">
                            @forelse($farms as $farm)
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" name="farm_ids[]" value="{{ $farm->id }}" id="farm_{{ $farm->id }}" @checked(in_array($farm->id, old('farm_ids', [])))>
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
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Create Account</button>
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

