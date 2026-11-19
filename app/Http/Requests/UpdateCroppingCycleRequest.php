<?php

namespace App\Http\Requests;

use App\Models\CroppingCycle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCroppingCycleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var CroppingCycle|null $cycle */
        $cycle = $this->route('cropping_cycle');

        return [
            'farm_plot_id' => ['required', 'integer', 'exists:farm_plots,id'],
            'cycle_code' => ['required', 'string', 'max:30', Rule::unique('cropping_cycles', 'cycle_code')->ignore($cycle?->id)],
            'cycle_name' => ['required', 'string', 'max:150'],
            'crop_type' => ['nullable', 'string', 'max:50'],
            'planting_date' => ['required', 'date'],
            'expected_harvest_date' => ['required', 'date', 'after_or_equal:planting_date'],
            'actual_harvest_date' => ['nullable', 'date', 'after_or_equal:planting_date'],
            'status' => ['required', Rule::in(array_keys(CroppingCycle::STATUSES))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
