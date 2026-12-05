@extends('layouts.app')

@section('title', 'Reports')
@section('page_title', 'Reports & Record Retrieval')
@section('page_subtitle', 'Filter database-backed farm records, open print-friendly layouts, or export to CSV')

@section('content')
    <!-- Report Type Selector Tabs -->
    <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach($reportTypes as $key => $label)
            <a
                href="{{ route('reports.index', array_merge($filters, ['type' => $key, 'category' => ''])) }}"
                class="btn btn-sm {{ $type === $key ? 'btn-primary' : 'btn-outline-secondary bg-white' }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Filter Panel -->
    <div class="ct-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">
                <input type="hidden" name="type" value="{{ $type }}">

                <div class="col-md-3">
                    <label for="farmer_id" class="form-label small fw-medium">Farmer</label>
                    <select id="farmer_id" name="farmer_id" data-farmer-select="farm_plot_id" class="form-select form-select-sm">
                        <option value="">All Authorized Farmers</option>
                        @foreach($farmers as $farmer)
                            <option value="{{ $farmer->id }}" @selected($filters['farmer_id'] == $farmer->id)>{{ $farmer->full_name }}</option>
                        @endforeach
                    </select>
                </div>

                @if($type !== 'farmers')
                    <div class="col-md-3">
                        <label for="farm_plot_id" class="form-label small fw-medium">Farm Plot</label>
                        <select id="farm_plot_id" name="farm_plot_id" data-plot-select="cropping_cycle_id" class="form-select form-select-sm">
                            <option value="">All Authorized Plots</option>
                            @foreach($plots as $plot)
                                <option value="{{ $plot->id }}" data-farmer-id="{{ $plot->farm?->farmer_id }}" @selected($filters['farm_plot_id'] == $plot->id)>{{ $plot->plot_code }} — {{ $plot->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if(!in_array($type, ['farmers', 'plots'], true))
                    <div class="col-md-3">
                        <label for="cropping_cycle_id" class="form-label small fw-medium">Cropping Cycle</label>
                        <select id="cropping_cycle_id" name="cropping_cycle_id" class="form-select form-select-sm">
                            <option value="">All Cycles</option>
                            @foreach($cycles as $cycle)
                                <option value="{{ $cycle->id }}" data-plot-id="{{ $cycle->farm_plot_id }}" @selected($filters['cropping_cycle_id'] == $cycle->id)>{{ $cycle->cycle_code }} — {{ $cycle->cycle_name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if(in_array($type, ['activities', 'inputs', 'expenses'], true))
                    <div class="col-md-3">
                        <label for="category" class="form-label small fw-medium">Category / Type</label>
                        <select id="category" name="category" class="form-select form-select-sm">
                            <option value="">All Categories</option>
                            @php
                                $categoryOptions = match($type) {
                                    'activities' => \App\Models\CultivationActivity::localizedActivityTypes(),
                                    'inputs' => \App\Models\AgriculturalInput::localizedCategories(),
                                    'expenses' => \App\Models\ProductionExpense::localizedCategories(),
                                    default => [],
                                };
                            @endphp
                            @foreach($categoryOptions as $catKey => $catLabel)
                                <option value="{{ $catKey }}" @selected($filters['category'] === $catKey)>{{ $catLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if($type !== 'plots')
                    <div class="col-md-2">
                        <label for="date_from" class="form-label small fw-medium">Date From</label>
                        <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label for="date_to" class="form-label small fw-medium">Date To</label>
                        <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] }}" class="form-control form-control-sm">
                    </div>
                @endif

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-funnel me-1"></i>Apply Filters</button>
                    <a href="{{ route('reports.index', ['type' => $type]) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Report Results Card -->
    <div class="ct-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <span class="fw-bold">{{ $reportTypes[$type] }}</span>
                <span class="badge badge-soft-secondary ms-2">{{ $reportData['rows']->count() }} record(s)</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('reports.print', array_merge($filters, ['type' => $type])) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-printer me-1"></i>Print-Friendly View
                </a>
                <a href="{{ route('reports.csv', array_merge($filters, ['type' => $type])) }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-download me-1"></i>Download CSV
                </a>
            </div>
        </div>

        <div class="card-body p-0">
            @include('reports.partials.table', ['type' => $type, 'reportData' => $reportData, 'filters' => $filters])
        </div>
    </div>
@endsection

