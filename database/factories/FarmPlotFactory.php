<?php

namespace Database\Factories;

use App\Models\Farm;
use App\Models\FarmPlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FarmPlot>
 */
class FarmPlotFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'farm_id' => Farm::factory(),
            'plot_code' => 'PLT-'.fake()->unique()->numerify('###'),
            'name' => 'Block '.fake()->randomElement(['A', 'B', 'C', 'North', 'South']).'-'.fake()->numberBetween(1, 9),
            'area_hectares' => fake()->randomFloat(2, 0.5, 4.5),
            'sugarcane_variety' => fake()->randomElement(['Phil 2009-1969', 'VMC 84-524', 'Phil 8013', 'Phil 99-1793']),
            'status' => FarmPlot::STATUS_ACTIVE,
            'notes' => null,
        ];
    }
}
