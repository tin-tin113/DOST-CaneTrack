<?php

namespace App\Http\Requests;

use App\Models\CroppingCycle;
use App\Models\HarvestRecord;
use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHarvestRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        return $user->isAdmin() || $user->assignedFarms()->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();
        $plotId = (int) $this->input('farm_plot_id');
        /** @var HarvestRecord|null $existingRecord */
        $existingRecord = $this->route('harvest_record');

        return [
            'farm_plot_id' => [
                'required',
                'integer',
                'exists:farm_plots,id',
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    if ($user === null || !$user->canAccessPlot((int) $value)) {
                        $fail('You are not authorized to record harvests for the selected farm plot.');
                    }
                },
            ],
            'cropping_cycle_id' => [
                'required',
                'integer',
                'exists:cropping_cycles,id',
                function (string $attribute, mixed $value, Closure $fail) use ($plotId, $existingRecord): void {
                    if ($existingRecord instanceof HarvestRecord && $existingRecord->croppingCycle?->status === CroppingCycle::STATUS_CLOSED) {
                        $fail('Cannot edit or move a harvest record belonging to a Closed cropping cycle.');

                        return;
                    }

                    $cycle = CroppingCycle::query()
                        ->where('id', (int) $value)
                        ->where('farm_plot_id', $plotId)
                        ->first();

                    if ($cycle === null) {
                        $fail('The selected cropping cycle does not belong to the chosen farm plot.');

                        return;
                    }

                    if ($cycle->status === CroppingCycle::STATUS_PLANNED) {
                        $fail('Harvest cannot be recorded for a cropping cycle that is still in Planned status.');

                        return;
                    }

                    if ($cycle->status === CroppingCycle::STATUS_CLOSED) {
                        $fail('Harvest cannot be recorded or edited on a Closed cropping cycle.');
                    }
                },
            ],
            'harvest_date' => [
                'bail',
                'required',
                'date',
                'before_or_equal:today',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $cycleId = (int) $this->input('cropping_cycle_id');
                    $cycle = CroppingCycle::query()->find($cycleId);

                    if ($cycle !== null && $cycle->planting_date !== null) {
                        try {
                            $harvestDate = Carbon::parse((string) $value)->startOfDay();
                        } catch (\Throwable) {
                            return;
                        }

                        if ($harvestDate->lt($cycle->planting_date->copy()->startOfDay())) {
                            $fail('Harvest date cannot be earlier than the cropping cycle planting date (' . $cycle->planting_date->format('Y-m-d') . ').');
                        }
                    }
                },
            ],
            'quantity' => [
                'bail',
                'required',
                'numeric',
                'gt:0',
                'max:999999999.999',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $unit = (string) $this->input('unit', HarvestRecord::UNIT_KG);
                    $kg = HarvestRecord::convertToKilograms((string) $value, $unit);
                    if (bccomp($kg, '99999999999.999', 3) > 0) {
                        $fail('Harvest quantity exceeds the maximum supported weight (99,999,999.999 MT / 99,999,999,999.999 kg).');
                    }
                },
            ],
            'unit' => ['required', Rule::in(array_keys(HarvestRecord::UNITS))],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
