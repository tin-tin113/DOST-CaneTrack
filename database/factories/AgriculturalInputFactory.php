<?php

namespace Database\Factories;

use App\Models\AgriculturalInput;
use App\Models\CroppingCycle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AgriculturalInput>
 */
class AgriculturalInputFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->randomFloat(2, 2, 20);
        $unitCost = fake()->randomFloat(2, 250, 1850);

        return [
            'cropping_cycle_id' => CroppingCycle::factory(),
            'farm_plot_id' => fn (array $attributes) => CroppingCycle::query()->find($attributes['cropping_cycle_id'])?->farm_plot_id,
            'recorded_by' => User::factory(),
            'input_name' => fake()->randomElement(['Urea (46-0-0)', 'Complete Fertilizer (14-14-14)', 'Muriate of Potash (0-0-60)', 'Cane Points (Phil 2009-1969)', 'Pre-Emergence Herbicide']),
            'input_category' => fake()->randomElement(array_keys(AgriculturalInput::CATEGORIES)),
            'quantity' => $quantity,
            'unit' => fake()->randomElement(['bags', 'liters', 'lacsa']),
            'unit_cost' => $unitCost,
            'total_cost' => AgriculturalInput::calculateTotalCost($quantity, $unitCost),
            'date_used' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'remarks' => fake()->optional()->sentence(),
        ];
    }
}
