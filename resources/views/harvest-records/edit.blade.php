@extends('layouts.app')

@section('title', 'Edit Harvest Record')
@section('page_title', 'Edit Harvest Record')
@section('page_subtitle', 'Harvest #' . $harvest->id)

@section('content')
    <div class="ct-card">
        <div class="card-body">
            <form method="POST" action="{{ route('harvest-records.update', $harvest) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="farm_plot_id" class="form-label fw-medium">Farm Plot <span class="text-danger">*</span></label>
                        <select id="farm_plot_id" name="farm_plot_id" data-plot-select="cropping_cycle_id" class="form-select @error('farm_plot_id') is-invalid @enderror" required>
                            @foreach($plots as $plot)
                                <option value="{{ $plot->id }}" @selected(old('farm_plot_id', $harvest->farm_plot_id) == $plot->id)>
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
                                <option value="{{ $cycle->id }}" data-plot-id="{{ $cycle->farm_plot_id }}" @disabled(in_array($cycle->status, [\App\Models\CroppingCycle::STATUS_PLANNED, \App\Models\CroppingCycle::STATUS_CLOSED], true) && $cycle->id !== $harvest->cropping_cycle_id) @selected(old('cropping_cycle_id', $harvest->cropping_cycle_id) == $cycle->id)>
                                    {{ $cycle->cycle_code }} — {{ $cycle->cycle_name }} ({{ $cycle->statusLabel() }} · Planted {{ $cycle->planting_date->format('M d, Y') }})
                                </option>
                            @endforeach
                        </select>
                        @error('cropping_cycle_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="harvest_date" class="form-label fw-medium">Harvest Date <span class="text-danger">*</span></label>
                        <input type="date" id="harvest_date" name="harvest_date" value="{{ old('harvest_date', $harvest->harvest_date->format('Y-m-d')) }}" class="form-control @error('harvest_date') is-invalid @enderror" required>
                        @error('harvest_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="harvest_quantity" class="form-label fw-medium">Harvest Quantity <span class="text-danger">*</span></label>
                        <input type="number" step="0.001" min="0.001" id="harvest_quantity" name="quantity" value="{{ old('quantity', $harvest->quantity) }}" class="form-control @error('quantity') is-invalid @enderror" required>
                        @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="harvest_unit" class="form-label fw-medium">Unit of Measurement <span class="text-danger">*</span></label>
                        <select id="harvest_unit" name="unit" class="form-select @error('unit') is-invalid @enderror" required>
                            @foreach(\App\Models\HarvestRecord::localizedUnits() as $key => $label)
                                <option value="{{ $key }}" @selected(old('unit', $harvest->unit) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('unit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <div class="p-3 rounded bg-primary-soft d-flex justify-content-between align-items-center">
                            <span class="small fw-medium">Normalized Base-Unit Quantity:</span>
                            <span id="harvest_kg_preview" class="fs-5 fw-bold text-primary-ct">{{ number_format((float) $harvest->quantity_kg, 3) }} kg</span>
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="remarks" class="form-label fw-medium">Remarks</label>
                        <textarea id="remarks" name="remarks" rows="2" class="form-control @error('remarks') is-invalid @enderror">{{ old('remarks', $harvest->remarks) }}</textarea>
                        @error('remarks')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Update Harvest Record</button>
                    <a href="{{ route('harvest-records.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

