@extends('layouts.app')

@section('title', 'Cultivation Activity Details')
@section('page_title', 'Cultivation Activity #' . $activity->id)

@section('content')
    <div class="ct-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="badge bg-primary-soft">{{ $activity->activityTypeLabel() }}</span>
            <div class="d-flex gap-2">
                @can('update', $activity)
                    <a href="{{ route('cultivation-activities.edit', $activity) }}" class="btn btn-sm btn-primary">Edit</a>
                @endcan
                <a href="{{ route('cultivation-activities.index') }}" class="btn btn-sm btn-outline-secondary">Back</a>
            </div>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted">Activity Date</dt>
                <dd class="col-sm-8">{{ $activity->activity_date->format('F d, Y') }}</dd>

                <dt class="col-sm-4 text-muted">Farm Plot</dt>
                <dd class="col-sm-8">{{ $activity->farmPlot?->plot_code }} — {{ $activity->farmPlot?->name }} ({{ $activity->farmPlot?->farm?->name }})</dd>

                <dt class="col-sm-4 text-muted">Cropping Cycle</dt>
                <dd class="col-sm-8">{{ $activity->croppingCycle?->cycle_code }} — {{ $activity->croppingCycle?->cycle_name }}</dd>

                <dt class="col-sm-4 text-muted">Responsible Person</dt>
                <dd class="col-sm-8">{{ $activity->responsible_person }}</dd>

                <dt class="col-sm-4 text-muted">Description</dt>
                <dd class="col-sm-8">{{ $activity->description }}</dd>

                <dt class="col-sm-4 text-muted">Remarks</dt>
                <dd class="col-sm-8">{{ $activity->remarks ?: '—' }}</dd>

                <dt class="col-sm-4 text-muted">Recorded By</dt>
                <dd class="col-sm-8">{{ $activity->recorder?->name ?? 'Former User' }}</dd>
            </dl>
        </div>
    </div>
@endsection

