<?php

namespace App\Http\Requests;

use App\Models\CroppingCycle;
use App\Models\Farm;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFarmRequest extends FormRequest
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
        /** @var Farm|null $farm */
        $farm = $this->route('farm');

        return [
            'farm_code' => ['required', 'string', 'max:30', Rule::unique('farms', 'farm_code')->ignore($farm?->id)],
            'farmer_id' => ['required', 'integer', 'exists:farmers,id'],
            'name' => ['required', 'string', 'max:150'],
            'location' => ['required', 'string', Rule::in(array_keys(Farm::LOCATIONS))],
            'total_area_hectares' => [
                'nullable',
                'numeric',
                'min:0.01',
                'max:99999.99',
                function (string $attribute, mixed $value, Closure $fail) use ($farm): void {
                    if ($farm === null || $value === null || $value === '') {
                        return;
                    }

                    $allocated = round((float) $farm->plots()->sum('area_hectares'), 2);
                    if (round((float) $value, 2) < $allocated) {
                        $fail("Total farm area cannot be smaller than the combined area of its registered plots ({$allocated} ha).");
                    }
                },
            ],
            'status' => [
                'required',
                Rule::in(array_keys(Farm::STATUSES)),
                function (string $attribute, mixed $value, Closure $fail) use ($farm): void {
                    if (
                        $farm !== null
                        && $value !== Farm::STATUS_ACTIVE
                        && $farm->plots()->whereHas('croppingCycles', fn ($q) => $q->where('status', CroppingCycle::STATUS_ACTIVE))->exists()
                    ) {
                        $fail('Cannot mark this farm as Inactive while one or more of its plots still have an Active cropping cycle. Mark active cycles as Harvested or Closed first.');
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            'recordkeeper_ids' => ['nullable', 'array'],
            'recordkeeper_ids.*' => ['integer', Rule::exists('users', 'id')->where('role', User::ROLE_RECORDKEEPER)],
        ];
    }
}
