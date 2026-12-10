<?php

namespace App\Http\Requests;

use App\Models\AgriculturalInput;
use App\Models\CroppingCycle;
use App\Models\ProductionExpense;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductionExpenseRequest extends FormRequest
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
        $cycleId = (int) $this->input('cropping_cycle_id');
        /** @var ProductionExpense|null $existingExpense */
        $existingExpense = $this->route('production_expense');

        return [
            'farm_plot_id' => [
                'required',
                'integer',
                'exists:farm_plots,id',
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    if ($user === null || ! $user->canAccessPlot((int) $value)) {
                        $fail('You are not authorized to record expenses for the selected farm plot.');
                    }
                },
            ],
            'cropping_cycle_id' => [
                'required',
                'integer',
                'exists:cropping_cycles,id',
                function (string $attribute, mixed $value, Closure $fail) use ($plotId, $existingExpense): void {
                    if ($existingExpense instanceof ProductionExpense && $existingExpense->croppingCycle?->status === CroppingCycle::STATUS_CLOSED) {
                        $fail('Cannot edit or move a production expense belonging to a Closed cropping cycle.');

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
                        $fail('Cannot record or edit production expenses on a Closed cropping cycle.');
                    }
                },
            ],
            'agricultural_input_id' => [
                'nullable',
                'integer',
                'exists:agricultural_inputs,id',
                function (string $attribute, mixed $value, Closure $fail) use ($plotId, $cycleId): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $matches = AgriculturalInput::query()
                        ->where('id', (int) $value)
                        ->where('farm_plot_id', $plotId)
                        ->where('cropping_cycle_id', $cycleId)
                        ->exists();

                    if (! $matches) {
                        $fail('The linked agricultural input must belong to the same farm plot and cropping cycle.');
                    }
                },
            ],
            'category' => ['required', Rule::in(array_keys(ProductionExpense::CATEGORIES))],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
