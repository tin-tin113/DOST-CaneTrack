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
                <dd class="col-sm-8">{{ $input->recorder?->name ?? 'Former User' }}</dd>
            </dl>
        </div>
    </div>

    <div class="ct-card mt-4">
        <div class="card-header">Linked Expense Receipts ({{ $input->linkedExpenses->count() }})</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th class="text-end">Amount (PHP)</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($input->linkedExpenses as $exp)
                        <tr>
                            <td class="small text-nowrap">{{ $exp->expense_date->format('M d, Y') }}</td>
                            <td class="small">{{ $exp->categoryLabel() }}</td>
                            <td class="small">{{ $exp->description }}</td>
                            <td class="text-end small fw-semibold">PHP {{ number_format((float) $exp->amount, 2) }}</td>
                            <td class="text-end"><a href="{{ route('production-expenses.show', $exp) }}" class="btn btn-sm btn-outline-secondary">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-3 text-muted small">No linked production expense receipts reference this input.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

