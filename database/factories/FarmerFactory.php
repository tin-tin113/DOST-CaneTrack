<?php

namespace Database\Factories;

use App\Models\Farmer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Farmer>
 */
class FarmerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'farmer_code' => 'FRM-'.fake()->unique()->numerify('####'),
            'full_name' => fake()->name(),
            'contact_number' => '09'.fake()->numerify('#########'),
            'address_barangay' => fake()->randomElement(Farmer::ADDRESS_OPTIONS),
            'registration_date' => fake()->dateTimeBetween('-2 years', 'now')->format('Y-m-d'),
            'status' => Farmer::STATUS_ACTIVE,
            'notes' => null,
        ];
    }
}
