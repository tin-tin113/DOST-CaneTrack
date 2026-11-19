<?php

namespace Tests\Feature;

use App\Models\AgriculturalInput;
use App\Models\CroppingCycle;
use App\Models\FarmPlot;
use App\Models\ProductionExpense;
use App\Models\User;
use App\Services\ProductionMetricsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseAggregationTest extends TestCase
{
    use RefreshDatabase;

    public function test_expense_aggregation_combines_direct_expenses_and_inputs_without_double_counting(): void
    {
        $admin = User::factory()->admin()->create();
        $plot = FarmPlot::factory()->create();
        $cycle = CroppingCycle::factory()->create(['farm_plot_id' => $plot->id]);

        // Agricultural Input: 10 bags x PHP 1,500.00 = PHP 15,000.00
        $input = AgriculturalInput::query()->create([
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'recorded_by' => $admin->id,
            'input_name' => 'Urea (46-0-0)',
            'input_category' => AgriculturalInput::CATEGORY_FERTILIZER,
            'quantity' => 10,
            'unit' => 'bags',
            'unit_cost' => 1500.00,
            'date_used' => '2026-03-10',
        ]);

        // Direct Operational Expense: PHP 8,500.00 (unlinked -> included)
        ProductionExpense::query()->create([
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'agricultural_input_id' => null,
            'recorded_by' => $admin->id,
            'category' => ProductionExpense::CATEGORY_LABOR,
            'description' => 'Weeding crew wages',
            'amount' => 8500.00,
            'expense_date' => '2026-03-15',
        ]);

        // Linked Receipt Expense referencing the Urea Input: PHP 15,000.00 (MUST NOT be double-counted!)
        ProductionExpense::query()->create([
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'agricultural_input_id' => $input->id,
            'recorded_by' => $admin->id,
            'category' => ProductionExpense::CATEGORY_FERTILIZER,
            'description' => 'Receipt for Urea fertilizer',
            'amount' => 15000.00,
            'expense_date' => '2026-03-10',
        ]);

        /** @var ProductionMetricsService $metrics */
        $metrics = app(ProductionMetricsService::class);
        $summary = $metrics->getExpenseSummary($admin);

        $this->assertSame('8500.00', $summary['direct_expenses']);
        $this->assertSame('15000.00', $summary['agricultural_input_costs']);
        $this->assertSame('15000.00', $summary['linked_expense_records_total']);
        // Combined total must be 8,500 + 15,000 = 23,500 (NOT 38,500!)
        $this->assertSame('23500.00', $summary['total_recorded_expenses']);
    }

    public function test_negative_or_zero_expense_amount_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $plot = FarmPlot::factory()->create();
        $cycle = CroppingCycle::factory()->create(['farm_plot_id' => $plot->id]);

        $this->actingAs($admin)->post(route('production-expenses.store'), [
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'category' => ProductionExpense::CATEGORY_LABOR,
            'description' => 'Negative expense test',
            'amount' => '-250.00',
            'expense_date' => '2026-03-20',
        ])->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('production_expenses', 0);
    }
}
