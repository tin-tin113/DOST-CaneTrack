@extends('layouts.app')

@section('title', 'Edit Farmer')
@section('page_title', 'Edit Farmer Profile')
@section('page_subtitle', $farmer->farmer_code . ' — ' . $farmer->full_name)

@section('content')
    <div class="ct-card">
        <div class="card-body">
            <form method="POST" action="{{ route('farmers.update', $farmer) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="farmer_code" class="form-label fw-medium">Farmer ID <span class="text-danger">*</span></label>
                        <input type="text" id="farmer_code" name="farmer_code" value="{{ old('farmer_code', $farmer->farmer_code) }}" class="form-control @error('farmer_code') is-invalid @enderror" required>
                        @error('farmer_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-8">
                        <label for="full_name" class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
                        <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $farmer->full_name) }}" class="form-control @error('full_name') is-invalid @enderror" required>
                        @error('full_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="contact_number" class="form-label fw-medium">Contact Number (optional)</label>
                        <input type="text" id="contact_number" name="contact_number" value="{{ old('contact_number', $farmer->contact_number) }}" class="form-control @error('contact_number') is-invalid @enderror">
                        @error('contact_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="registration_date" class="form-label fw-medium">Registration Date <span class="text-danger">*</span></label>
                        <input type="date" id="registration_date" name="registration_date" value="{{ old('registration_date', $farmer->registration_date->format('Y-m-d')) }}" class="form-control @error('registration_date') is-invalid @enderror" required>
                        @error('registration_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="status" class="form-label fw-medium">Record Status <span class="text-danger">*</span></label>
                        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                            @foreach(\App\Models\Farmer::STATUSES as $key => $label)
                                <option value="{{ $key }}" @selected(old('status', $farmer->status) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="address_barangay" class="form-label fw-medium">Address (Brgy. Matab-ang, Talisay City)</label>
                        <select id="address_barangay" name="address_barangay" class="form-select @error('address_barangay') is-invalid @enderror">
                            <option value="">Select Hacienda / Sitio in Brgy. Matab-ang...</option>
                            @foreach(\App\Models\Farmer::ADDRESS_OPTIONS as $addr)
                                <option value="{{ $addr }}" @selected(old('address_barangay', $farmer->address_barangay) === $addr)>{{ $addr }}</option>
                            @endforeach
                        </select>
                        @error('address_barangay')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="notes" class="form-label fw-medium">Notes (optional)</label>
                        <textarea id="notes" name="notes" rows="3" class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $farmer->notes) }}</textarea>
                        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Update Farmer</button>
                    <a href="{{ route('farmers.show', $farmer) }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

