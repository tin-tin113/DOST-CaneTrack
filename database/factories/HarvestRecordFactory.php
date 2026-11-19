<?php

namespace Database\Factories;

use App\Models\CroppingCycle;
use App\Models\HarvestRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HarvestRecord>
 */
class HarvestRecordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $unit = fake()->randomElement([HarvestRecord::UNIT_KG, HarvestRecord::UNIT_TONS]);
        $quantity = $unit === HarvestRecord::UNIT_TONS
            ? fake()->randomFloat(2, 15, 95)
            : fake()->randomFloat(2, 5000, 45000);

        return [
            'cropping_cycle_id' => CroppingCycle::factory(),
            'farm_plot_id' => fn (array $attributes) => CroppingCycle::query()->find($attributes['cropping_cycle_id'])?->farm_plot_id,
            'recorded_by' => User::factory(),
            'harvest_date' => fake()->dateTimeBetween('-4 months', 'now')->format('Y-m-d'),
            'quantity' => $quantity,
            'unit' => $unit,
            'quantity_kg' => HarvestRecord::convertToKilograms($quantity, $unit),
            'remarks' => fake()->optional()->sentence(),
        ];
    }
}
