@extends('layouts.app')

@section('title', 'Production Expense Details')
@section('page_title', 'Production Expense #' . $expense->id)

@section('content')
    <div class="ct-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="badge badge-soft-secondary">{{ $expense->categoryLabel() }}</span>
            <div class="d-flex gap-2">
                @can('update', $expense)
                    <a href="{{ route('production-expenses.edit', $expense) }}" class="btn btn-sm btn-primary">Edit</a>
                @endcan
                <a href="{{ route('production-expenses.index') }}" class="btn btn-sm btn-outline-secondary">Back</a>
            </div>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted">Expense Date</dt>
                <dd class="col-sm-8">{{ $expense->expense_date->format('F d, Y') }}</dd>

                <dt class="col-sm-4 text-muted">Farm Plot</dt>
                <dd class="col-sm-8">{{ $expense->farmPlot?->plot_code }} — {{ $expense->farmPlot?->name }}</dd>

                <dt class="col-sm-4 text-muted">Cropping Cycle</dt>
                <dd class="col-sm-8">{{ $expense->croppingCycle?->cycle_code }} — {{ $expense->croppingCycle?->cycle_name }}</dd>

                <dt class="col-sm-4 text-muted">Description</dt>
                <dd class="col-sm-8">{{ $expense->description }}</dd>

                <dt class="col-sm-4 text-muted">Amount</dt>
                <dd class="col-sm-8 fw-bold text-primary-ct">PHP {{ number_format((float) $expense->amount, 2) }}</dd>

                <dt class="col-sm-4 text-muted">Cost Source</dt>
                <dd class="col-sm-8">
                    @if($expense->isLinkedToInput())
                        <span class="badge badge-soft-warning">Linked to Input #{{ $expense->agricultural_input_id }} ({{ $expense->agriculturalInput?->input_name }}) — Excluded from Combined Total</span>
                    @else
                        <span class="badge badge-soft-success">Direct Operational Expense (Included in Combined Total)</span>
                    @endif
                </dd>

                <dt class="col-sm-4 text-muted">Remarks</dt>
                <dd class="col-sm-8">{{ $expense->remarks ?: '—' }}</dd>

                <dt class="col-sm-4 text-muted">Recorded By</dt>
                <dd class="col-sm-8">{{ $expense->recorder?->name ?? 'Former User' }}</dd>
            </dl>
        </div>
    </div>
@endsection

