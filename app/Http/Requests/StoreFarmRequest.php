<?php

namespace App\Http\Requests;

use App\Models\Farm;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFarmRequest extends FormRequest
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
        return [
            'farm_code' => ['required', 'string', 'max:30', 'unique:farms,farm_code'],
            'farmer_id' => ['required', 'integer', 'exists:farmers,id'],
            'name' => ['required', 'string', 'max:150'],
            'location' => ['required', 'string', Rule::in(array_keys(Farm::LOCATIONS))],
            'total_area_hectares' => ['nullable', 'numeric', 'min:0.01', 'max:99999.99'],
            'status' => ['required', Rule::in(array_keys(Farm::STATUSES))],
            'notes' => ['nullable', 'string', 'max:2000'],
            'recordkeeper_ids' => ['nullable', 'array'],
            'recordkeeper_ids.*' => ['integer', Rule::exists('users', 'id')->where('role', User::ROLE_RECORDKEEPER)],
        ];
    }
}
