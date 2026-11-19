<?php

namespace Database\Factories;

use App\Models\CroppingCycle;
use App\Models\CultivationActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CultivationActivity>
 */
class CultivationActivityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cropping_cycle_id' => CroppingCycle::factory(),
            'farm_plot_id' => fn (array $attributes) => CroppingCycle::query()->find($attributes['cropping_cycle_id'])?->farm_plot_id,
            'recorded_by' => User::factory(),
            'activity_type' => fake()->randomElement(array_keys(CultivationActivity::ACTIVITY_TYPES)),
            'activity_date' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'description' => fake()->sentence(8),
            'responsible_person' => fake()->name(),
            'remarks' => fake()->optional()->sentence(),
        ];
    }
}
