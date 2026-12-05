<?php

namespace App\Http\Requests;

use App\Models\Farmer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFarmerRequest extends FormRequest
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
            'farmer_code' => ['required', 'string', 'max:30', 'unique:farmers,farmer_code'],
            'full_name' => ['required', 'string', 'max:150'],
            'contact_number' => ['nullable', 'string', 'max:30', 'regex:/^[\d\s+\-()]{7,30}$/'],
            'address_barangay' => ['nullable', 'string', Rule::in(Farmer::ADDRESS_OPTIONS)],
            'registration_date' => ['required', 'date'],
            'status' => ['required', Rule::in(array_keys(Farmer::STATUSES))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
