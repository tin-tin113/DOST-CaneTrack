@extends('layouts.app')

@section('title', 'Add Production Expense')
@section('page_title', 'Add Production Expense')
@section('page_subtitle', 'Record direct farm operational costs without duplicating input costs')

@section('content')
    <div class="ct-card">
        <div class="card-body">
            <form method="POST" action="{{ route('production-expenses.store') }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="farm_plot_id" class="form-label fw-medium">Farm Plot <span class="text-danger">*</span></label>
                        <select id="farm_plot_id" name="farm_plot_id" data-plot-select="cropping_cycle_id" class="form-select @error('farm_plot_id') is-invalid @enderror" required>
                            <option value="">Select Farm Plot...</option>
                            @foreach($plots as $plot)
                                <option value="{{ $plot->id }}" @selected(old('farm_plot_id', $selectedPlotId) == $plot->id)>
                                    {{ $plot->plot_code }} — {{ $plot->name }} ({{ $plot->farm?->name }})
                                </option>
                            @endforeach
                        </select>
                        @error('farm_plot_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="cropping_cycle_id" class="form-label fw-medium">Cropping Cycle <span class="text-danger">*</span></label>
                        <select id="cropping_cycle_id" name="cropping_cycle_id" data-cycle-select="agricultural_input_id" class="form-select @error('cropping_cycle_id') is-invalid @enderror" required>
                            <option value="">Select Cropping Cycle...</option>
                            @foreach($cycles as $cycle)
                                <option value="{{ $cycle->id }}" data-plot-id="{{ $cycle->farm_plot_id }}" @disabled($cycle->status === \App\Models\CroppingCycle::STATUS_CLOSED) @selected(old('cropping_cycle_id', $selectedCycleId) == $cycle->id)>
                                    {{ $cycle->cycle_code }} — {{ $cycle->cycle_name }} ({{ $cycle->statusLabel() }})
                                </option>
                            @endforeach
                        </select>
                        @error('cropping_cycle_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="category" class="form-label fw-medium">Expense Category <span class="text-danger">*</span></label>
                        <select id="category" name="category" class="form-select @error('category') is-invalid @enderror" required>
                            <option value="">Select Category...</option>
                            @foreach(\App\Models\ProductionExpense::localizedCategories() as $key => $label)
                                <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="amount" class="form-label fw-medium">Amount (PHP) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" id="amount" name="amount" value="{{ old('amount') }}" class="form-control @error('amount') is-invalid @enderror" required>
                        @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="expense_date" class="form-label fw-medium">Expense Date <span class="text-danger">*</span></label>
                        <input type="date" id="expense_date" name="expense_date" value="{{ old('expense_date', now()->format('Y-m-d')) }}" class="form-control @error('expense_date') is-invalid @enderror" required>
                        @error('expense_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label fw-medium">Description <span class="text-danger">*</span></label>
                        <input type="text" id="description" name="description" value="{{ old('description') }}" class="form-control @error('description') is-invalid @enderror" placeholder="e.g., Manual weeding labor wages (8 workers)" required>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="agricultural_input_id" class="form-label fw-medium">Link to Existing Agricultural Input (Optional — Prevents Double-Counting)</label>
                        <select id="agricultural_input_id" name="agricultural_input_id" class="form-select @error('agricultural_input_id') is-invalid @enderror">
                            <option value="">None (Direct Production Expense — Included in Combined Total)</option>
                            @foreach($inputs as $inp)
                                <option value="{{ $inp->id }}" data-cycle-id="{{ $inp->cropping_cycle_id }}" @selected(old('agricultural_input_id') == $inp->id)>
                                    #{{ $inp->id }} — {{ $inp->input_name }} (PHP {{ number_format((float) $inp->total_cost, 2) }} | {{ $inp->croppingCycle?->cycle_code }})
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Leave as "None" for regular labor, equipment rental, or hauling expenses. Only select an input if logging a receipt for an input already recorded in Agricultural Inputs.</div>
                        @error('agricultural_input_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="remarks" class="form-label fw-medium">Remarks (optional)</label>
                        <textarea id="remarks" name="remarks" rows="2" class="form-control @error('remarks') is-invalid @enderror">{{ old('remarks') }}</textarea>
                        @error('remarks')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Expense</button>
                    <a href="{{ route('production-expenses.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

