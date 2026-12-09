<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('canetrack.nav.dashboard')) — CaneTrack</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
<div class="ct-wrapper">
    <div id="ctSidebarBackdrop" class="ct-sidebar-backdrop"></div>

    <aside id="ctSidebar" class="ct-sidebar no-print" aria-label="Main navigation">
        <div class="ct-sidebar-brand d-flex align-items-center justify-content-between">
            <a href="{{ route('dashboard') }}" class="text-decoration-none d-flex align-items-center gap-2">
                <span class="rounded-3 bg-white text-primary-ct d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="bi bi-flower1 fs-5"></i>
                </span>
                <div>
                    <span class="brand-title d-block">CaneTrack</span>
                    <span class="brand-subtitle">{{ __('canetrack.app_subtitle') }}</span>
                </div>
            </a>
            <button id="ctSidebarClose" type="button" class="btn btn-sm text-white d-lg-none" aria-label="Close menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <nav class="ct-sidebar-nav">
            <div class="ct-nav-section">{{ __('canetrack.nav.overview') }}</div>
            <a href="{{ route('dashboard') }}" class="ct-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i>
                <span>{{ __('canetrack.nav.dashboard') }}</span>
            </a>

            <div class="ct-nav-section">{{ __('canetrack.nav.farm_registry') }}</div>
            <a href="{{ route('farmers.index') }}" class="ct-nav-link {{ request()->routeIs('farmers.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i>
                <span>{{ __('canetrack.nav.farmers') }}</span>
            </a>
            <a href="{{ route('farms.index') }}" class="ct-nav-link {{ request()->routeIs('farms.*', 'farm-plots.*') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i>
                <span>{{ __('canetrack.nav.farms_plots') }}</span>
            </a>
            <a href="{{ route('cropping-cycles.index') }}" class="ct-nav-link {{ request()->routeIs('cropping-cycles.*') ? 'active' : '' }}">
                <i class="bi bi-calendar3-range"></i>
                <span>{{ __('canetrack.nav.cropping_cycles') }}</span>
            </a>

            <div class="ct-nav-section">{{ __('canetrack.nav.production_monitoring') }}</div>
            <a href="{{ route('cultivation-activities.index') }}" class="ct-nav-link {{ request()->routeIs('cultivation-activities.*') ? 'active' : '' }}">
                <i class="bi bi-clipboard2-check"></i>
                <span>{{ __('canetrack.nav.cultivation_activities') }}</span>
            </a>
            <a href="{{ route('agricultural-inputs.index') }}" class="ct-nav-link {{ request()->routeIs('agricultural-inputs.*') ? 'active' : '' }}">
                <i class="bi bi-box-seam"></i>
                <span>{{ __('canetrack.nav.agricultural_inputs') }}</span>
            </a>
            <a href="{{ route('production-expenses.index') }}" class="ct-nav-link {{ request()->routeIs('production-expenses.*') ? 'active' : '' }}">
                <i class="bi bi-cash-stack"></i>
                <span>{{ __('canetrack.nav.production_expenses') }}</span>
            </a>
            <a href="{{ route('harvest-records.index') }}" class="ct-nav-link {{ request()->routeIs('harvest-records.*') ? 'active' : '' }}">
                <i class="bi bi-truck"></i>
                <span>{{ __('canetrack.nav.harvest_monitoring') }}</span>
            </a>

            <div class="ct-nav-section">{{ __('canetrack.nav.insights_admin') }}</div>
            <a href="{{ route('forecasts.index') }}" class="ct-nav-link {{ request()->routeIs('forecasts.*') ? 'active' : '' }}">
                <i class="bi bi-graph-up-arrow"></i>
                <span>{{ __('canetrack.nav.forecasts') }}</span>
            </a>
            <a href="{{ route('reports.index') }}" class="ct-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>{{ __('canetrack.nav.reports') }}</span>
            </a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('users.index') }}" class="ct-nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                    <i class="bi bi-shield-lock"></i>
                    <span>{{ __('canetrack.nav.user_management') }}</span>
                </a>
                <a href="{{ route('audit-logs.index') }}" class="ct-nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
                    <i class="bi bi-journal-text"></i>
                    <span>{{ __('canetrack.nav.audit_logs') }}</span>
                </a>
            @endif
            <form method="POST" action="{{ route('logout') }}" class="mt-2 pt-2 border-top border-white border-opacity-10">
                @csrf
                <button type="submit" class="ct-nav-link">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>{{ __('canetrack.nav.logout') }}</span>
                </button>
            </form>
        </nav>
    </aside>

    <div class="ct-main">
        <header class="ct-topbar d-flex align-items-center justify-content-between gap-2 gap-md-3 no-print">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button id="ctSidebarToggle" type="button" class="btn btn-outline-secondary btn-sm d-lg-none flex-shrink-0" aria-label="Toggle navigation" aria-controls="ctSidebar" aria-expanded="false">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="h5 mb-0 fw-bold text-truncate">@yield('page_title', __('canetrack.nav.dashboard'))</h1>
                    @hasSection('page_subtitle')
                        <div class="small text-muted text-truncate d-none d-sm-block">@yield('page_subtitle')</div>
                    @endif
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 gap-sm-3 flex-shrink-0">
                <!-- Compact Pill Language Switcher -->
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

                <div class="vr d-none d-md-block opacity-25 my-1"></div>

                <div class="text-end d-none d-md-block">
                    <div class="fw-semibold small lh-sm">{{ auth()->user()->name }}</div>
                    <span class="badge {{ auth()->user()->isAdmin() ? 'bg-primary-soft' : 'badge-soft-info' }} fw-medium">
                        {{ auth()->user()->roleLabel() }}
                    </span>
                </div>
                <a href="{{ route('profile.edit') }}" class="btn btn-outline-secondary btn-sm rounded-circle" title="{{ __('canetrack.nav.my_profile') }}">
                    <i class="bi bi-person"></i>
                </a>
            </div>
        </header>

        <main class="ct-content">
            @include('partials.alerts')
            @yield('content')
        </main>
    </div>
</div>

<!-- Reusable Delete Confirmation Modal -->
<div class="modal fade" id="ctDeleteModal" tabindex="-1" aria-labelledby="ctDeleteModalLabel" aria-hidden="true" data-delete-template="{{ __('canetrack.actions.delete_confirm_template') }}">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold text-danger" id="ctDeleteModalLabel">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ __('canetrack.actions.confirm_deletion') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="ctDeleteModalMessage" class="mb-0">Are you sure you want to delete this record?</p>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">{{ __('canetrack.actions.cancel') }}</button>
                <form id="ctDeleteModalForm" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash me-1"></i>{{ __('canetrack.actions.delete_record') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@stack('scripts')
</body>
</html>

