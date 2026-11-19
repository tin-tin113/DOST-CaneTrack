@extends('layouts.app')

@section('title', 'Agricultural Input Details')
@section('page_title', $input->input_name)

@section('content')
    <div class="ct-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="badge badge-soft-warning">{{ $input->categoryLabel() }}</span>
            <div class="d-flex gap-2">
                @can('update', $input)
                    <a href="{{ route('agricultural-inputs.edit', $input) }}" class="btn btn-sm btn-primary">Edit</a>
                @endcan
                <a href="{{ route('agricultural-inputs.index') }}" class="btn btn-sm btn-outline-secondary">Back</a>
            </div>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted">Date Used</dt>
                <dd class="col-sm-8">{{ $input->date_used->format('F d, Y') }}</dd>

                <dt class="col-sm-4 text-muted">Farm Plot</dt>
                <dd class="col-sm-8">{{ $input->farmPlot?->plot_code }} — {{ $input->farmPlot?->name }} ({{ $input->farmPlot?->farm?->name }})</dd>

                <dt class="col-sm-4 text-muted">Cropping Cycle</dt>
                <dd class="col-sm-8">{{ $input->croppingCycle?->cycle_code }} — {{ $input->croppingCycle?->cycle_name }}</dd>

                <dt class="col-sm-4 text-muted">Quantity &amp; Unit</dt>
                <dd class="col-sm-8">{{ number_format((float) $input->quantity, 3) }} {{ $input->unit }}</dd>

                <dt class="col-sm-4 text-muted">Unit Cost</dt>
                <dd class="col-sm-8">PHP {{ number_format((float) $input->unit_cost, 2) }}</dd>

                <dt class="col-sm-4 text-muted">Calculated Total Cost</dt>
                <dd class="col-sm-8 fw-bold text-primary-ct">PHP {{ number_format((float) $input->total_cost, 2) }}</dd>

                <dt class="col-sm-4 text-muted">Remarks</dt>
                <dd class="col-sm-8">{{ $input->remarks ?: '—' }}</dd>

                <dt class="col-sm-4 text-muted">Recorded By</dt>
                <dd class="col-sm-8">{{ $input->recorder?->name ?? 'System' }}</dd>
            </dl>
        </div>
    </div>
@endsection

