@extends('layouts.app')

@section('title', 'Register Farm Plot')
@section('page_title', 'Register Farm Plot')
@section('page_subtitle', 'Add a sugarcane production plot to an existing farm')

@section('content')
    <div class="ct-card">
        <div class="card-body">
            <form method="POST" action="{{ route('farm-plots.store') }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="plot_code" class="form-label fw-medium">Plot ID / Code <span class="text-danger">*</span></label>
                        <input type="text" id="plot_code" name="plot_code" value="{{ old('plot_code', $suggestedCode) }}" class="form-control @error('plot_code') is-invalid @enderror" required>
                        @error('plot_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-8">
                        <label for="name" class="form-label fw-medium">Plot Name <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="e.g., North Block A" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="farm_id" class="form-label fw-medium">Parent Farm <span class="text-danger">*</span></label>
                        <select id="farm_id" name="farm_id" class="form-select @error('farm_id') is-invalid @enderror" required>
                            <option value="">Select Farm...</option>
                            @foreach($farms as $farm)
                                @php
                                    $allocated = (float) ($farm->plots_sum_area_hectares ?? 0);
                                    $remaining = $farm->total_area_hectares !== null ? max(0, round((float) $farm->total_area_hectares - $allocated, 2)) : null;
                                @endphp
                                <option
                                    value="{{ $farm->id }}"
                                    data-total-area="{{ $farm->total_area_hectares !== null ? number_format((float) $farm->total_area_hectares, 2, '.', '') : '' }}"
                                    data-remaining-area="{{ $remaining !== null ? number_format($remaining, 2, '.', '') : '' }}"
                                    @selected(old('farm_id', $selectedFarmId) == $farm->id)
                                >
                                    {{ $farm->farm_code }} — {{ $farm->name }} ({{ $farm->farmer?->full_name }})
                                </option>
                            @endforeach
                        </select>
                        @error('farm_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-3">
                        <label for="area_hectares" class="form-label fw-medium">Area (Hectares) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" id="area_hectares" name="area_hectares" value="{{ old('area_hectares') }}" class="form-control @error('area_hectares') is-invalid @enderror" required>
                        <div id="farm_capacity_hint" class="form-text"></div>
                        @error('area_hectares')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-3">
                        <label for="status" class="form-label fw-medium">Plot Status <span class="text-danger">*</span></label>
                        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                            @foreach(\App\Models\FarmPlot::STATUSES as $key => $label)
                                <option value="{{ $key }}" @selected(old('status', \App\Models\FarmPlot::STATUS_ACTIVE) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="sugarcane_variety" class="form-label fw-medium">Sugarcane Variety (optional)</label>
                        <input type="text" id="sugarcane_variety" name="sugarcane_variety" value="{{ old('sugarcane_variety') }}" class="form-control @error('sugarcane_variety') is-invalid @enderror" placeholder="e.g., Phil 2009-1969, VMC 84-524, Phil 8013">
                        @error('sugarcane_variety')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="notes" class="form-label fw-medium">Notes</label>
                        <textarea id="notes" name="notes" rows="3" class="form-control @error('notes') is-invalid @enderror">{{ old('notes') }}</textarea>
                        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Register Plot</button>
                    <a href="{{ route('farms.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

