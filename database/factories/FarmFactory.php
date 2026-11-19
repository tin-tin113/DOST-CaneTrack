<?php

namespace Database\Factories;

use App\Models\Farm;
use App\Models\Farmer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Farm>
 */
class FarmFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'farm_code' => 'FARM-'.fake()->unique()->numerify('###'),
            'farmer_id' => Farmer::factory(),
            'name' => fake()->randomElement(['Hacienda Mana-ul', 'Hacienda Gusa', 'Hacienda Bongyod']).' Smallholder Farm',
            'location' => fake()->randomElement(array_keys(Farm::LOCATIONS)),
            'total_area_hectares' => fake()->randomFloat(2, 1.5, 12.0),
            'status' => Farm::STATUS_ACTIVE,
            'notes' => null,
        ];
    }
}
