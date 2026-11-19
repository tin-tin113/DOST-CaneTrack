<?php

namespace Database\Factories;

use App\Models\CroppingCycle;
use App\Models\ProductionExpense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductionExpense>
 */
class ProductionExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cropping_cycle_id' => CroppingCycle::factory(),
            'farm_plot_id' => fn (array $attributes) => CroppingCycle::query()->find($attributes['cropping_cycle_id'])?->farm_plot_id,
            'agricultural_input_id' => null,
            'recorded_by' => User::factory(),
            'category' => fake()->randomElement(array_keys(ProductionExpense::CATEGORIES)),
            'description' => fake()->sentence(5),
            'amount' => fake()->randomFloat(2, 500, 15000),
            'expense_date' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'remarks' => fake()->optional()->sentence(),
        ];
    }
}
