<?php

namespace App\Http\Requests;

use App\Models\AgriculturalInput;
use App\Models\CroppingCycle;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAgriculturalInputRequest extends FormRequest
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

        return [
            'farm_plot_id' => [
                'required',
                'integer',
                'exists:farm_plots,id',
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    if ($user === null || ! $user->canAccessPlot((int) $value)) {
                        $fail('You are not authorized to record inputs for the selected farm plot.');
                    }
                },
            ],
            'cropping_cycle_id' => [
                'required',
                'integer',
                'exists:cropping_cycles,id',
                function (string $attribute, mixed $value, Closure $fail) use ($plotId): void {
                    $matches = CroppingCycle::query()
                        ->where('id', (int) $value)
                        ->where('farm_plot_id', $plotId)
                        ->exists();

                    if (! $matches) {
                        $fail('The selected cropping cycle does not belong to the chosen farm plot.');
                    }
                },
            ],
            'input_name' => ['required', 'string', 'max:150'],
            'input_category' => ['required', Rule::in(array_keys(AgriculturalInput::CATEGORIES))],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.999'],
            'unit' => ['required', 'string', 'max:30'],
            'unit_cost' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'date_used' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
