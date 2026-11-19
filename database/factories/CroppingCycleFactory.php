<?php

namespace Database\Factories;

use App\Models\CroppingCycle;
use App\Models\FarmPlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CroppingCycle>
 */
class CroppingCycleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $planting = fake()->dateTimeBetween('-12 months', '-2 months');
        $expectedHarvest = (clone $planting)->modify('+11 months');

        return [
            'farm_plot_id' => FarmPlot::factory(),
            'cycle_code' => 'CYC-'.fake()->unique()->numerify('2026-###'),
            'cycle_name' => 'CY 2025-2026 '.fake()->randomElement(['Plant Cane', '1st Ratoon']),
            'crop_type' => fake()->randomElement(['Plant Cane', 'Ratoon 1', 'Ratoon 2']),
            'planting_date' => $planting->format('Y-m-d'),
            'expected_harvest_date' => $expectedHarvest->format('Y-m-d'),
            'actual_harvest_date' => null,
            'status' => CroppingCycle::STATUS_ACTIVE,
            'notes' => null,
        ];
    }
}
