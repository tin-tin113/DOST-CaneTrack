<?php

namespace App\Http\Requests;

use App\Models\CroppingCycle;
use App\Models\Farm;
use App\Models\FarmPlot;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFarmPlotRequest extends FormRequest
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
        /** @var FarmPlot|null $plot */
        $plot = $this->route('farm_plot');
        $farmId = (int) $this->input('farm_id');

        return [
            'farm_id' => [
                'required',
                'integer',
                'exists:farms,id',
                function (string $attribute, mixed $value, Closure $fail) use ($plot): void {
                    if ($plot !== null && (int) $value !== (int) $plot->farm_id && $plot->hasDependentRecords()) {
                        $fail('Cannot reassign this farm plot to another farm because it already has linked cropping cycles or production records.');
                    }
                },
            ],
            'plot_code' => ['required', 'string', 'max:30', Rule::unique('farm_plots', 'plot_code')->ignore($plot?->id)],
            'name' => ['required', 'string', 'max:150'],
            'area_hectares' => [
                'required',
                'numeric',
                'min:0.01',
                'max:99999.99',
                function (string $attribute, mixed $value, Closure $fail) use ($farmId, $plot): void {
                    $farm = Farm::query()->find($farmId);
                    if ($farm === null || $farm->total_area_hectares === null) {
                        return;
                    }

                    $existingSum = (float) $farm->plots()
                        ->when($plot !== null, fn ($q) => $q->where('id', '!=', $plot->id))
                        ->sum('area_hectares');
                    $newTotal = round($existingSum + (float) $value, 2);

                    if ($newTotal > (float) $farm->total_area_hectares) {
                        $remaining = max(0, round((float) $farm->total_area_hectares - $existingSum, 2));
                        $fail("Plot area exceeds the parent farm's remaining capacity ({$remaining} ha available out of {$farm->total_area_hectares} ha).");
                    }
                },
            ],
            'sugarcane_variety' => ['nullable', 'string', 'max:100'],
            'status' => [
                'required',
                Rule::in(array_keys(FarmPlot::STATUSES)),
                function (string $attribute, mixed $value, Closure $fail) use ($plot): void {
                    if (
                        $plot !== null
                        && $value !== FarmPlot::STATUS_ACTIVE
                        && $plot->croppingCycles()->where('status', CroppingCycle::STATUS_ACTIVE)->exists()
                    ) {
                        $fail('Cannot set this farm plot to Fallow or Inactive while it still has an Active cropping cycle. Mark the cycle as Harvested or Closed first.');
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
