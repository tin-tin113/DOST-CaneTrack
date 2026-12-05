@extends('layouts.app')

@section('title', 'Edit Cultivation Activity')
@section('page_title', 'Edit Cultivation Activity')
@section('page_subtitle', 'Activity #' . $activity->id)

@section('content')
    <div class="ct-card">
        <div class="card-body">
            <form method="POST" action="{{ route('cultivation-activities.update', $activity) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="farm_plot_id" class="form-label fw-medium">Farm Plot <span class="text-danger">*</span></label>
                        <select id="farm_plot_id" name="farm_plot_id" data-plot-select="cropping_cycle_id" class="form-select @error('farm_plot_id') is-invalid @enderror" required>
                            @foreach($plots as $plot)
                                <option value="{{ $plot->id }}" @selected(old('farm_plot_id', $activity->farm_plot_id) == $plot->id)>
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
                                <option value="{{ $cycle->id }}" data-plot-id="{{ $cycle->farm_plot_id }}" @disabled($cycle->status === \App\Models\CroppingCycle::STATUS_CLOSED && $cycle->id !== $activity->cropping_cycle_id) @selected(old('cropping_cycle_id', $activity->cropping_cycle_id) == $cycle->id)>
                                    {{ $cycle->cycle_code }} — {{ $cycle->cycle_name }} ({{ $cycle->statusLabel() }})
                                </option>
                            @endforeach
                        </select>
                        @error('cropping_cycle_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="activity_type" class="form-label fw-medium">Activity Type <span class="text-danger">*</span></label>
                        <select id="activity_type" name="activity_type" data-other-toggle="other_activity_wrapper" class="form-select @error('activity_type') is-invalid @enderror" required>
                            @foreach(\App\Models\CultivationActivity::localizedActivityTypes() as $key => $label)
                                <option value="{{ $key }}" @selected(old('activity_type', $activity->activity_type) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('activity_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="activity_date" class="form-label fw-medium">Activity Date <span class="text-danger">*</span></label>
                        <input type="date" id="activity_date" name="activity_date" value="{{ old('activity_date', $activity->activity_date->format('Y-m-d')) }}" class="form-control @error('activity_date') is-invalid @enderror" required>
                        @error('activity_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="responsible_person" class="form-label fw-medium">Responsible Person <span class="text-danger">*</span></label>
                        <input type="text" id="responsible_person" name="responsible_person" list="responsible_person_suggestions" value="{{ old('responsible_person', $activity->responsible_person) }}" class="form-control @error('responsible_person') is-invalid @enderror" placeholder="Select or type worker/farmer name" autocomplete="off" required>
                        <datalist id="responsible_person_suggestions">
                            @foreach($responsibleSuggestions as $personName)
                                <option value="{{ $personName }}">
                            @endforeach
                        </datalist>
                        @error('responsible_person')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    @php($isOtherType = old('activity_type', $activity->activity_type) === \App\Models\CultivationActivity::TYPE_OTHER)
                    <div id="other_activity_wrapper" class="col-12" style="{{ $isOtherType ? '' : 'display: none;' }}">
                        <label for="other_activity_name" class="form-label fw-medium">Specify Other Activity <span class="text-danger">*</span></label>
                        <input type="text" id="other_activity_name" name="other_activity_name" value="{{ old('other_activity_name', $activity->other_activity_name) }}" class="form-control @error('other_activity_name') is-invalid @enderror" placeholder="e.g., Stubble Shaving, Trash Mulching, Off-Barring, Hilling-Up">
                        @error('other_activity_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label fw-medium">Activity Description <span class="text-danger">*</span></label>
                        <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror" required>{{ old('description', $activity->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="remarks" class="form-label fw-medium">Remarks</label>
                        <textarea id="remarks" name="remarks" rows="2" class="form-control @error('remarks') is-invalid @enderror">{{ old('remarks', $activity->remarks) }}</textarea>
                        @error('remarks')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Update Activity</button>
                    <a href="{{ route('cultivation-activities.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

