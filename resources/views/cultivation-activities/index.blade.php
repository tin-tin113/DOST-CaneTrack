@extends('layouts.app')

@section('title', 'Cultivation Activities')
@section('page_title', 'Cultivation Activity Monitoring')
@section('page_subtitle', 'Log and review field operations across sugarcane plots and cropping cycles')

@section('content')
    <div class="ct-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('cultivation-activities.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="search" class="form-label small fw-medium">Search</label>
                    <input type="text" id="search" name="search" value="{{ $filters['search'] }}" class="form-control form-control-sm" placeholder="Description or responsible person...">
                </div>
                <div class="col-md-2">
                    <label for="farm_plot_id" class="form-label small fw-medium">Farm Plot</label>
                    <select id="farm_plot_id" name="farm_plot_id" class="form-select form-select-sm">
                        <option value="">All Plots</option>
                        @foreach($plots as $plot)
                            <option value="{{ $plot->id }}" @selected($filters['plotId'] == $plot->id)>{{ $plot->plot_code }} — {{ $plot->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="cropping_cycle_id" class="form-label small fw-medium">Cropping Cycle</label>
                    <select id="cropping_cycle_id" name="cropping_cycle_id" class="form-select form-select-sm">
                        <option value="">All Cycles</option>
                        @foreach($cycles as $cycle)
                            <option value="{{ $cycle->id }}" @selected($filters['cycleId'] == $cycle->id)>{{ $cycle->cycle_code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="activity_type" class="form-label small fw-medium">Activity Type</label>
                    <select id="activity_type" name="activity_type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        @foreach(\App\Models\CultivationActivity::localizedActivityTypes() as $key => $label)
                            <option value="{{ $key }}" @selected($filters['activityType'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('cultivation-activities.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="ct-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Cultivation Activities ({{ $activities->total() }})</span>
            @can('create', \App\Models\CultivationActivity::class)
                <a href="{{ route('cultivation-activities.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Record Activity
                </a>
            @endcan
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Plot / Cycle</th>
                        <th>Activity Type</th>
                        <th>Description</th>
                        <th>Responsible Person</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activities as $activity)
                        <tr>
                            <td class="text-nowrap small">{{ $activity->activity_date->format('M d, Y') }}</td>
                            <td class="small">
                                <div class="fw-medium">{{ $activity->farmPlot?->plot_code }} — {{ $activity->farmPlot?->name }}</div>
                                <div class="text-muted">{{ $activity->croppingCycle?->cycle_code }}</div>
                            </td>
                            <td><span class="badge bg-primary-soft">{{ $activity->activityTypeLabel() }}</span></td>
                            <td class="small">
                                <div>{{ $activity->description }}</div>
                                @if($activity->remarks)
                                    <div class="text-muted fst-italic">Remarks: {{ $activity->remarks }}</div>
                                @endif
                            </td>
                            <td class="small text-nowrap">{{ $activity->responsible_person }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('cultivation-activities.show', $activity) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                                @can('update', $activity)
                                    <a href="{{ route('cultivation-activities.edit', $activity) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                @endcan
                                @can('delete', $activity)
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-delete-url="{{ route('cultivation-activities.destroy', $activity) }}" data-delete-label="this cultivation activity" title="Delete"><i class="bi bi-trash"></i></button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-5 text-muted">No cultivation activities found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($activities->hasPages())
            <div class="card-footer bg-white">{{ $activities->links() }}</div>
        @endif
    </div>
@endsection

