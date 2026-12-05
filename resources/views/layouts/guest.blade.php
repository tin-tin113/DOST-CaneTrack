<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — CaneTrack</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="ct-auth-bg d-flex align-items-center justify-content-center py-4 px-3">
    <div class="w-100" style="max-width: 440px;">
        <div class="d-flex justify-content-end mb-2">
            <div class="ct-lang-switch d-inline-flex" role="group" aria-label="Language switcher">
                <form method="POST" action="{{ route('locale.update') }}" class="d-inline">
                    @csrf
                    <input type="hidden" name="locale" value="en">
                    <button type="submit" class="ct-lang-btn {{ app()->getLocale() === 'en' ? 'active' : '' }}" title="Switch to English">EN</button>
                </form>
                <form method="POST" action="{{ route('locale.update') }}" class="d-inline">
                    @csrf
                    <input type="hidden" name="locale" value="hil">
                    <button type="submit" class="ct-lang-btn {{ app()->getLocale() === 'hil' ? 'active' : '' }}" title="Bayluhan sa Hiligaynon">HIL</button>
                </form>
            </div>
        </div>

        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center rounded-4 text-white mb-2 shadow-sm" style="width: 56px; height: 56px; background-color: var(--ct-primary);">
                <i class="bi bi-flower1 fs-2"></i>
            </div>
            <h1 class="h3 fw-bold mb-1 text-primary-ct">CaneTrack</h1>
            <p class="text-muted small mb-0">{{ __('canetrack.system_name') }}<br>{{ __('canetrack.locale_banner') }}</p>
        </div>

        <div class="ct-card p-4 shadow-sm">
            @include('partials.alerts')
            @yield('content')
        </div>

        <p class="text-center text-muted small mt-3 mb-0">
            {{ __('canetrack.auth.authorized_only') }}
        </p>
    </div>
</body>
</html>
