<?php

namespace App\Http\Requests;

use App\Models\CroppingCycle;
use App\Models\CultivationActivity;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCultivationActivityRequest extends FormRequest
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
        /** @var CultivationActivity|null $existingActivity */
        $existingActivity = $this->route('cultivation_activity');

        return [
            'farm_plot_id' => [
                'required',
                'integer',
                'exists:farm_plots,id',
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    if ($user === null || ! $user->canAccessPlot((int) $value)) {
                        $fail('You are not authorized to record data for the selected farm plot.');
                    }
                },
            ],
            'cropping_cycle_id' => [
                'required',
                'integer',
                'exists:cropping_cycles,id',
                function (string $attribute, mixed $value, Closure $fail) use ($plotId, $existingActivity): void {
                    if ($existingActivity instanceof CultivationActivity && $existingActivity->croppingCycle?->status === CroppingCycle::STATUS_CLOSED) {
                        $fail('Cannot edit or move a cultivation activity belonging to a Closed cropping cycle.');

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

                    if ($cycle->status === CroppingCycle::STATUS_CLOSED) {
                        $fail('Cannot record or edit cultivation activities on a Closed cropping cycle.');
                    }
                },
            ],
            'activity_type' => ['required', Rule::in(array_keys(CultivationActivity::ACTIVITY_TYPES))],
            'other_activity_name' => [
                'nullable',
                'required_if:activity_type,'.CultivationActivity::TYPE_OTHER,
                'string',
                'max:150',
            ],
            'activity_date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:2000'],
            'responsible_person' => ['required', 'string', 'max:150'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
