@extends('layouts.app')

@section('title', 'Harvest Record Details')
@section('page_title', 'Harvest Record #' . $harvest->id)

@section('content')
    <div class="ct-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Harvest Delivery Summary</span>
            <div class="d-flex gap-2">
                @can('update', $harvest)
                    <a href="{{ route('harvest-records.edit', $harvest) }}" class="btn btn-sm btn-primary">Edit</a>
                @endcan
                <a href="{{ route('harvest-records.index') }}" class="btn btn-sm btn-outline-secondary">Back</a>
            </div>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted">Harvest Date</dt>
                <dd class="col-sm-8">{{ $harvest->harvest_date->format('F d, Y') }}</dd>

                <dt class="col-sm-4 text-muted">Farm Plot</dt>
                <dd class="col-sm-8">{{ $harvest->farmPlot?->plot_code }} — {{ $harvest->farmPlot?->name }} ({{ $harvest->farmPlot?->farm?->name }})</dd>

                <dt class="col-sm-4 text-muted">Cropping Cycle</dt>
                <dd class="col-sm-8">{{ $harvest->croppingCycle?->cycle_code }} — {{ $harvest->croppingCycle?->cycle_name }}</dd>

                <dt class="col-sm-4 text-muted">Recorded Quantity</dt>
                <dd class="col-sm-8">{{ number_format((float) $harvest->quantity, 3) }} {{ $harvest->unitLabel() }}</dd>

                <dt class="col-sm-4 text-muted">Normalized Quantity (kg)</dt>
                <dd class="col-sm-8 fw-bold text-success">{{ number_format((float) $harvest->quantity_kg, 3) }} kg ({{ number_format((float) \App\Models\HarvestRecord::kilogramsToMetricTons($harvest->quantity_kg), 3) }} MT)</dd>

                <dt class="col-sm-4 text-muted">Remarks</dt>
                <dd class="col-sm-8">{{ $harvest->remarks ?: '—' }}</dd>

                <dt class="col-sm-4 text-muted">Recorded By</dt>
                <dd class="col-sm-8">{{ $harvest->recorder?->name ?? 'Former User' }}</dd>
            </dl>
        </div>
    </div>
@endsection

