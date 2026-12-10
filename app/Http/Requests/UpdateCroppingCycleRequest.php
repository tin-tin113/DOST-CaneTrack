<?php

namespace App\Http\Requests;

use App\Models\CroppingCycle;
use App\Models\Farm;
use App\Models\FarmPlot;
use Carbon\Carbon;
use Closure;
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
        $plotId = (int) $this->input('farm_plot_id');

        return [
            'farm_plot_id' => [
                'required',
                'integer',
                'exists:farm_plots,id',
                function (string $attribute, mixed $value, Closure $fail) use ($cycle): void {
                    if ($cycle !== null && (int) $value !== (int) $cycle->farm_plot_id && $cycle->hasDependentRecords()) {
                        $fail('Cannot reassign this cropping cycle to another plot because it already has linked activities, inputs, expenses, or harvest records.');
                    }
                },
            ],
            'cycle_code' => ['required', 'string', 'max:30', Rule::unique('cropping_cycles', 'cycle_code')->ignore($cycle?->id)],
            'cycle_name' => ['required', 'string', 'max:150'],
            'crop_type' => ['nullable', 'string', Rule::in(array_keys(CroppingCycle::CROP_TYPES))],
            'planting_date' => [
                'bail',
                'required',
                'date',
                function (string $attribute, mixed $value, Closure $fail) use ($cycle): void {
                    if ($cycle === null) {
                        return;
                    }

                    $earliestHarvest = $cycle->harvestRecords()->min('harvest_date');
                    if ($earliestHarvest !== null) {
                        try {
                            $plantingDate = Carbon::parse((string) $value)->startOfDay();
                            $earliestDate = Carbon::parse((string) $earliestHarvest)->startOfDay();
                        } catch (\Throwable) {
                            return;
                        }

                        if ($plantingDate->gt($earliestDate)) {
                            $fail('Planting date cannot be later than an existing harvest record date (' . $earliestDate->format('Y-m-d') . ').');
                        }
                    }
                },
            ],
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
                function (string $attribute, mixed $value, Closure $fail) use ($cycle, $plotId): void {
                    if ($value === CroppingCycle::STATUS_PLANNED && $cycle !== null && $cycle->harvestRecords()->exists()) {
                        $fail('Cannot revert status to Planned because harvest records already exist for this cycle.');

                        return;
                    }

                    if ($value !== CroppingCycle::STATUS_ACTIVE || $plotId <= 0) {
                        return;
                    }

                    $plot = FarmPlot::query()->with('farm')->find($plotId);
                    if ($plot !== null && $plot->farm?->status !== Farm::STATUS_ACTIVE) {
                        $fail('An active cropping cycle requires an Active farm. Update the farm status first.');

                        return;
                    }

                    if ($plot !== null && $plot->status !== FarmPlot::STATUS_ACTIVE) {
                        $fail('An active cropping cycle requires an Active farm plot. Update the plot status first.');

                        return;
                    }

                    $hasOtherActive = CroppingCycle::query()
                        ->where('farm_plot_id', $plotId)
                        ->where('status', CroppingCycle::STATUS_ACTIVE)
                        ->when($cycle !== null, fn($q) => $q->where('id', '!=', $cycle->id))
                        ->exists();

                    if ($hasOtherActive) {
                        $fail('This farm plot already has another active cropping cycle. Mark it as Harvested or Closed first.');
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
