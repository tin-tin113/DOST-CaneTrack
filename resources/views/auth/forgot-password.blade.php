@extends('layouts.guest')

@section('title', 'Forgot Password')

@section('content')
    <h2 class="h5 fw-bold mb-1">Reset your password</h2>
    <p class="text-muted small mb-4">Enter your account email and we will generate a password reset link.</p>

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label fw-medium">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                class="form-control @error('email') is-invalid @enderror"
                required
                autofocus
            >
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
            <i class="bi bi-envelope me-1"></i>Send Password Reset Link
        </button>

        <div class="text-center mt-3">
            <a href="{{ route('login') }}" class="small text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i>Back to Sign In
            </a>
        </div>
    </form>
@endsection

