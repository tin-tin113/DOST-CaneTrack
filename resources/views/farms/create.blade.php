@extends('layouts.app')

@section('title', 'Register Farm')
@section('page_title', 'Register Farm')
@section('page_subtitle', 'Associate a sugarcane farm with a registered farmer')

@section('content')
    <div class="ct-card">
        <div class="card-body">
            <form method="POST" action="{{ route('farms.store') }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="farm_code" class="form-label fw-medium">Farm ID <span
                                class="text-danger">*</span></label>
                        <input type="text" id="farm_code" name="farm_code" value="{{ old('farm_code', $suggestedCode) }}"
                            class="form-control @error('farm_code') is-invalid @enderror" required>
                        @error('farm_code')
                        <div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-8">
                        <label for="name" class="form-label fw-medium">Farm Name <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}"
                            class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="farmer_id" class="form-label fw-medium">Assigned Farmer <span
                                class="text-danger">*</span></label>
                        <select id="farmer_id" name="farmer_id" class="form-select @error('farmer_id') is-invalid @enderror"
                            required>
                            <option value="">Select Farmer...</option>
                            @foreach($farmers as $farmer)
                                <option value="{{ $farmer->id }}" @selected(old('farmer_id', $selectedFarmerId ?? null) == $farmer->id)>
                                    {{ $farmer->farmer_code }} — {{ $farmer->full_name }}{{ $farmer->status !== \App\Models\Farmer::STATUS_ACTIVE ? ' (Inactive)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('farmer_id')
                        <div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-3">
                        <label for="total_area_hectares" class="form-label fw-medium">Total Area (ha)</label>
                        <input type="number" step="0.01" min="0.01" id="total_area_hectares" name="total_area_hectares"
                            value="{{ old('total_area_hectares') }}"
                            class="form-control @error('total_area_hectares') is-invalid @enderror">
                        @error('total_area_hectares')
                        <div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-3">
                        <label for="status" class="form-label fw-medium">Status <span class="text-danger">*</span></label>
                        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror"
                            required>
                            @foreach(\App\Models\Farm::STATUSES as $key => $label)
                                <option value="{{ $key }}" @selected(old('status', \App\Models\Farm::STATUS_ACTIVE) === $key)>
                                    {{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')
                        <div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="location" class="form-label fw-medium">Hacienda / Farm Location (Brgy. Matab-ang) <span
                                class="text-danger">*</span></label>
                        <select id="location" name="location" class="form-select @error('location') is-invalid @enderror" required>
                            <option value="">Select Hacienda in Brgy. Matab-ang...</option>
                            @foreach(\App\Models\Farm::LOCATIONS as $value => $label)
                                <option value="{{ $value }}" @selected(old('location') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('location')
                        <div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-medium">Assign Farm Recordkeepers (optional)</label>
                        <div class="border rounded p-3 bg-light">
                            @forelse($recordkeepers as $rk)
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" name="recordkeeper_ids[]"
                                        value="{{ $rk->id }}" id="rk_{{ $rk->id }}" @checked(in_array($rk->id, old('recordkeeper_ids', [])))>
                                    <label class="form-check-label" for="rk_{{ $rk->id }}">
                                        {{ $rk->name }} <span class="text-muted small">({{ $rk->email }}){{ ! $rk->is_active ? ' [Inactive]' : '' }}</span>
                                    </label>
                                </div>
                            @empty
                                <div class="small text-muted">No farm recordkeeper accounts created yet.</div>
                            @endforelse
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="notes" class="form-label fw-medium">Notes</label>
                        <textarea id="notes" name="notes" rows="3"
                            class="form-control @error('notes') is-invalid @enderror">{{ old('notes') }}</textarea>
                        @error('notes')
                        <div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Register Farm</button>
                    <a href="{{ route('farms.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection