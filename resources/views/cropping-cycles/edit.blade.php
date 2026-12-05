@extends('layouts.app')

@section('title', 'Edit Cropping Cycle')
@section('page_title', 'Edit Cropping Cycle')
@section('page_subtitle', $cycle->cycle_code . ' — ' . $cycle->cycle_name)

@section('content')
    <div class="ct-card">
        <div class="card-body">
            <form method="POST" action="{{ route('cropping-cycles.update', $cycle) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="cycle_code" class="form-label fw-medium">Cycle Code <span class="text-danger">*</span></label>
                        <input type="text" id="cycle_code" name="cycle_code" value="{{ old('cycle_code', $cycle->cycle_code) }}" class="form-control @error('cycle_code') is-invalid @enderror" required>
                        @error('cycle_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-8">
                        <label for="cycle_name" class="form-label fw-medium">Cycle Name <span class="text-danger">*</span></label>
                        <input type="text" id="cycle_name" name="cycle_name" value="{{ old('cycle_name', $cycle->cycle_name) }}" class="form-control @error('cycle_name') is-invalid @enderror" required>
                        @error('cycle_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="farm_plot_id" class="form-label fw-medium">Assigned Farm Plot <span class="text-danger">*</span></label>
                        <select id="farm_plot_id" name="farm_plot_id" class="form-select @error('farm_plot_id') is-invalid @enderror" required>
                            @foreach($plots as $plot)
                                <option value="{{ $plot->id }}" @selected(old('farm_plot_id', $cycle->farm_plot_id) == $plot->id)>
                                    {{ $plot->plot_code }} — {{ $plot->name }} ({{ $plot->farm?->name }}){{ $plot->status !== \App\Models\FarmPlot::STATUS_ACTIVE ? ' ['.$plot->statusLabel().']' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('farm_plot_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-3">
                        <label for="crop_type" class="form-label fw-medium">Crop Type</label>
                        <select id="crop_type" name="crop_type" class="form-select @error('crop_type') is-invalid @enderror">
                            <option value="">Select Type...</option>
                            @foreach(\App\Models\CroppingCycle::localizedCropTypes() as $key => $label)
                                <option value="{{ $key }}" @selected(old('crop_type', $cycle->crop_type) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('crop_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-3">
                        <label for="status" class="form-label fw-medium">Cycle Status <span class="text-danger">*</span></label>
                        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                            @foreach(\App\Models\CroppingCycle::localizedStatuses() as $key => $label)
                                <option value="{{ $key }}" @selected(old('status', $cycle->status) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="planting_date" class="form-label fw-medium">Planting Date <span class="text-danger">*</span></label>
                        <input type="date" id="planting_date" name="planting_date" value="{{ old('planting_date', $cycle->planting_date->format('Y-m-d')) }}" class="form-control @error('planting_date') is-invalid @enderror" required>
                        @error('planting_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="expected_harvest_date" class="form-label fw-medium">Planned Harvest Date <span class="text-danger">*</span></label>
                        <input type="date" id="expected_harvest_date" name="expected_harvest_date" value="{{ old('expected_harvest_date', $cycle->expected_harvest_date->format('Y-m-d')) }}" class="form-control @error('expected_harvest_date') is-invalid @enderror" required>
                        @error('expected_harvest_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="actual_harvest_date" class="form-label fw-medium">Actual Harvest Date</label>
                        <input type="date" id="actual_harvest_date" name="actual_harvest_date" value="{{ old('actual_harvest_date', $cycle->actual_harvest_date?->format('Y-m-d')) }}" class="form-control @error('actual_harvest_date') is-invalid @enderror">
                        @error('actual_harvest_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="notes" class="form-label fw-medium">Notes</label>
                        <textarea id="notes" name="notes" rows="3" class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $cycle->notes) }}</textarea>
                        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Update Cropping Cycle</button>
                    <a href="{{ route('cropping-cycles.show', $cycle) }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

