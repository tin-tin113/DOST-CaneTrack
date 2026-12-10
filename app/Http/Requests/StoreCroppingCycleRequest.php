<?php

namespace App\Http\Requests;

use App\Models\CroppingCycle;
use App\Models\Farm;
use App\Models\FarmPlot;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCroppingCycleRequest extends FormRequest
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
        $plotId = (int) $this->input('farm_plot_id');

        return [
            'farm_plot_id' => ['required', 'integer', 'exists:farm_plots,id'],
            'cycle_code' => ['required', 'string', 'max:30', 'unique:cropping_cycles,cycle_code'],
            'cycle_name' => ['required', 'string', 'max:150'],
            'crop_type' => ['nullable', 'string', Rule::in(array_keys(CroppingCycle::CROP_TYPES))],
            'planting_date' => ['required', 'date'],
            'expected_harvest_date' => ['required', 'date', 'after_or_equal:planting_date'],
            'actual_harvest_date' => [
                'bail',
                'nullable',
                'date',
                'after_or_equal:planting_date',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value !== null && $value !== '' && $this->input('status') === CroppingCycle::STATUS_PLANNED) {
                        $fail('Actual harvest date cannot be set while the cropping cycle status is Planned.');
                    }
                },
            ],
            'status' => [
                'required',
                Rule::in(array_keys(CroppingCycle::STATUSES)),
                function (string $attribute, mixed $value, Closure $fail) use ($plotId): void {
                    if ($value !== CroppingCycle::STATUS_ACTIVE || $plotId <= 0) {
                        return;
                    }

                    $plot = FarmPlot::query()->with('farm')->find($plotId);
                    if ($plot !== null && $plot->farm?->status !== Farm::STATUS_ACTIVE) {
                        $fail('An active cropping cycle can only be created on an Active farm. Update the farm status first.');

                        return;
                    }

                    if ($plot !== null && $plot->status !== FarmPlot::STATUS_ACTIVE) {
                        $fail('An active cropping cycle can only be created on an Active farm plot. Update the plot status first.');

                        return;
                    }

                    $hasOtherActive = CroppingCycle::query()
                        ->where('farm_plot_id', $plotId)
                        ->where('status', CroppingCycle::STATUS_ACTIVE)
                        ->exists();

                    if ($hasOtherActive) {
                        $fail('This farm plot already has an active cropping cycle. Mark the existing cycle as Harvested or Closed first.');
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
