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
        /** @var AgriculturalInput|null $existingInput */
        $existingInput = $this->route('agricultural_input');
        $hasLinkedExpenses = $existingInput instanceof AgriculturalInput && $existingInput->hasDependentRecords();

        return [
            'farm_plot_id' => [
                'required',
                'integer',
                'exists:farm_plots,id',
                function (string $attribute, mixed $value, Closure $fail) use ($user, $existingInput, $hasLinkedExpenses): void {
                    if ($user === null || ! $user->canAccessPlot((int) $value)) {
                        $fail('You are not authorized to record inputs for the selected farm plot.');

                        return;
                    }

                    if ($hasLinkedExpenses && (int) $value !== (int) $existingInput->farm_plot_id) {
                        $fail('Cannot change the farm plot while production expense receipts are linked to this input.');
                    }
                },
            ],
            'cropping_cycle_id' => [
                'required',
                'integer',
                'exists:cropping_cycles,id',
                function (string $attribute, mixed $value, Closure $fail) use ($plotId, $existingInput, $hasLinkedExpenses): void {
                    if ($existingInput instanceof AgriculturalInput && $existingInput->croppingCycle?->status === CroppingCycle::STATUS_CLOSED) {
                        $fail('Cannot edit or move an agricultural input belonging to a Closed cropping cycle.');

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
                        $fail('Cannot record or edit agricultural inputs on a Closed cropping cycle.');

                        return;
                    }

                    if ($hasLinkedExpenses && (int) $value !== (int) $existingInput->cropping_cycle_id) {
                        $fail('Cannot change the cropping cycle while production expense receipts are linked to this input.');
                    }
                },
            ],
            'input_name' => ['required', 'string', 'max:150'],
            'input_category' => ['required', Rule::in(array_keys(AgriculturalInput::CATEGORIES))],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999.999'],
            'unit' => ['required', 'string', 'max:30'],
            'unit_cost' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $qty = $this->input('quantity');
                    if (! is_numeric($qty) || ! is_numeric($value) || (float) $qty <= 0 || (float) $value < 0) {
                        return;
                    }

                    $total = AgriculturalInput::calculateTotalCost((string) $qty, (string) $value);
                    if (bccomp($total, '999999999999.99', 2) > 0) {
                        $fail('Computed total cost exceeds the maximum supported amount (PHP 999,999,999,999.99).');
                    }
                },
            ],
            'date_used' => ['required', 'date', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
