@extends('layouts.guest')

@section('title', __('canetrack.auth.sign_in_btn'))

@section('content')
    <h2 class="h5 fw-bold mb-1">{{ __('canetrack.auth.sign_in_title') }}</h2>
    <p class="text-muted small mb-4">{{ __('canetrack.auth.sign_in_subtitle') }}</p>

    <form method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label fw-medium">{{ __('canetrack.auth.email') }}</label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                class="form-control @error('email') is-invalid @enderror"
                placeholder="name@canetrack.local"
                required
                autofocus
            >
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label for="password" class="form-label fw-medium mb-1">{{ __('canetrack.auth.password') }}</label>
                <a href="{{ route('password.request') }}" class="small text-decoration-none">{{ __('canetrack.auth.forgot_password') }}</a>
            </div>
            <input
                type="password"
                id="password"
                name="password"
                class="form-control @error('password') is-invalid @enderror"
                required
            >
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
            <label class="form-check-label small" for="remember">{{ __('canetrack.auth.remember_me') }}</label>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
            <i class="bi bi-box-arrow-in-right me-1"></i>{{ __('canetrack.auth.sign_in_btn') }}
        </button>
    </form>
@endsection
