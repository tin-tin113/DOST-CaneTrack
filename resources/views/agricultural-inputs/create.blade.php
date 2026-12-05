@extends('layouts.app')

@section('title', 'Record Agricultural Input')
@section('page_title', 'Record Agricultural Input')
@section('page_subtitle', 'Log farm inputs with automatic server-side cost calculation')

@section('content')
    <div class="ct-card">
        <div class="card-body">
            <form method="POST" action="{{ route('agricultural-inputs.store') }}">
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
                        <select id="cropping_cycle_id" name="cropping_cycle_id" class="form-select @error('cropping_cycle_id') is-invalid @enderror" required>
                            <option value="">Select Cropping Cycle...</option>
                            @foreach($cycles as $cycle)
                                <option value="{{ $cycle->id }}" data-plot-id="{{ $cycle->farm_plot_id }}" @disabled($cycle->status === \App\Models\CroppingCycle::STATUS_CLOSED) @selected(old('cropping_cycle_id', $selectedCycleId) == $cycle->id)>
                                    {{ $cycle->cycle_code }} — {{ $cycle->cycle_name }} ({{ $cycle->statusLabel() }})
                                </option>
                            @endforeach
                        </select>
                        @error('cropping_cycle_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="input_name" class="form-label fw-medium">Input Name <span class="text-danger">*</span></label>
                        <input type="text" id="input_name" name="input_name" value="{{ old('input_name') }}" class="form-control @error('input_name') is-invalid @enderror" placeholder="e.g., Urea Fertilizer (46-0-0)" required>
                        @error('input_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-3">
                        <label for="input_category" class="form-label fw-medium">Category <span class="text-danger">*</span></label>
                        <select id="input_category" name="input_category" class="form-select @error('input_category') is-invalid @enderror" required>
                            <option value="">Select...</option>
                            @foreach(\App\Models\AgriculturalInput::localizedCategories() as $key => $label)
                                <option value="{{ $key }}" @selected(old('input_category') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('input_category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-3">
                        <label for="date_used" class="form-label fw-medium">Date Used <span class="text-danger">*</span></label>
                        <input type="date" id="date_used" name="date_used" value="{{ old('date_used', now()->format('Y-m-d')) }}" class="form-control @error('date_used') is-invalid @enderror" required>
                        @error('date_used')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="input_quantity" class="form-label fw-medium">Quantity <span class="text-danger">*</span></label>
                        <input type="number" step="0.001" min="0.001" id="input_quantity" name="quantity" value="{{ old('quantity') }}" class="form-control @error('quantity') is-invalid @enderror" required>
                        @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="unit" class="form-label fw-medium">Unit of Measurement <span class="text-danger">*</span></label>
                        <input type="text" id="unit" name="unit" list="common_units" value="{{ old('unit', 'bags') }}" class="form-control @error('unit') is-invalid @enderror" required>
                        <datalist id="common_units">
                            @foreach(\App\Models\AgriculturalInput::COMMON_UNITS as $unit)
                                <option value="{{ $unit }}">
                            @endforeach
                        </datalist>
                        @error('unit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="input_unit_cost" class="form-label fw-medium">Unit Cost (PHP) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" id="input_unit_cost" name="unit_cost" value="{{ old('unit_cost') }}" class="form-control @error('unit_cost') is-invalid @enderror" required>
                        @error('unit_cost')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <div class="p-3 rounded bg-primary-soft d-flex justify-content-between align-items-center">
                            <span class="small fw-medium">Computed Total Input Cost (Quantity &times; Unit Cost):</span>
                            <span id="input_total_cost_preview" class="fs-5 fw-bold text-primary-ct">PHP 0.00</span>
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="remarks" class="form-label fw-medium">Remarks (optional)</label>
                        <textarea id="remarks" name="remarks" rows="2" class="form-control @error('remarks') is-invalid @enderror">{{ old('remarks') }}</textarea>
                        @error('remarks')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Input Record</button>
                    <a href="{{ route('agricultural-inputs.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

