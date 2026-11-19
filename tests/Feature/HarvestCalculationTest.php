<?php

namespace Tests\Feature;

use App\Models\CroppingCycle;
use App\Models\FarmPlot;
use App\Models\HarvestRecord;
use App\Models\User;
use App\Services\ProductionMetricsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HarvestCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_harvest_records_convert_to_kilograms_and_aggregate_correctly(): void
    {
        $admin = User::factory()->admin()->create();
        $plotA = FarmPlot::factory()->create(['plot_code' => 'PLT-A']);
        $plotB = FarmPlot::factory()->create(['plot_code' => 'PLT-B']);
        $cycleA1 = CroppingCycle::factory()->create([
            'farm_plot_id' => $plotA->id,
            'cycle_code' => 'CYC-A1',
            'planting_date' => '2025-01-10',
            'expected_harvest_date' => '2025-12-10',
        ]);
        $cycleB1 = CroppingCycle::factory()->create([
            'farm_plot_id' => $plotB->id,
            'cycle_code' => 'CYC-B1',
            'planting_date' => '2025-03-01',
            'expected_harvest_date' => '2026-02-01',
        ]);

        // Record 50.5 Metric Tons (= 50,500 kg)
        $this->actingAs($admin)->post(route('harvest-records.store'), [
            'farm_plot_id' => $plotA->id,
            'cropping_cycle_id' => $cycleA1->id,
            'harvest_date' => '2025-11-15',
            'quantity' => '50.500',
            'unit' => HarvestRecord::UNIT_TONS,
            'remarks' => 'Batch 1',
        ])->assertRedirect(route('harvest-records.index'));

        // Record 12,500 kg directly on same plot/cycle
        $this->actingAs($admin)->post(route('harvest-records.store'), [
            'farm_plot_id' => $plotA->id,
            'cropping_cycle_id' => $cycleA1->id,
            'harvest_date' => '2026-01-10',
            'quantity' => '12500',
            'unit' => HarvestRecord::UNIT_KG,
            'remarks' => 'Batch 2',
        ])->assertRedirect(route('harvest-records.index'));

        // Record 20 Metric Tons (= 20,000 kg) on Plot B
        $this->actingAs($admin)->post(route('harvest-records.store'), [
            'farm_plot_id' => $plotB->id,
            'cropping_cycle_id' => $cycleB1->id,
            'harvest_date' => '2026-02-12',
            'quantity' => '20',
            'unit' => HarvestRecord::UNIT_TONS,
        ])->assertRedirect(route('harvest-records.index'));

        /** @var ProductionMetricsService $metrics */
        $metrics = app(ProductionMetricsService::class);
        $summary = $metrics->getHarvestSummary($admin);

        // Total across all plots: 50,500 + 12,500 + 20,000 = 83,000 kg = 83.000 MT
        $this->assertSame('83000.000', $summary['total_kg']);
        $this->assertSame('83.000', $summary['total_metric_tons']);
        $this->assertCount(2, $summary['by_plot']);
        $this->assertCount(2, $summary['by_cycle']);
        $this->assertCount(2, $summary['historical_by_year']);

        // Plot A total = 63,000 kg
        $plotATotal = collect($summary['by_plot'])->firstWhere('plot_id', $plotA->id);
        $this->assertSame('63000.000', $plotATotal['total_kg']);
    }

    public function test_negative_harvest_quantity_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $plot = FarmPlot::factory()->create();
        $cycle = CroppingCycle::factory()->create(['farm_plot_id' => $plot->id]);

        $this->actingAs($admin)->post(route('harvest-records.store'), [
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'harvest_date' => '2026-03-01',
            'quantity' => '-10',
            'unit' => HarvestRecord::UNIT_TONS,
        ])->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('harvest_records', 0);
    }

    public function test_harvest_cannot_be_recorded_on_planned_cycle_or_before_planting_date(): void
    {
        $admin = User::factory()->admin()->create();
        $plot = FarmPlot::factory()->create();

        $plannedCycle = CroppingCycle::factory()->create([
            'farm_plot_id' => $plot->id,
            'planting_date' => '2026-06-01',
            'expected_harvest_date' => '2027-05-01',
            'status' => CroppingCycle::STATUS_PLANNED,
        ]);

        $this->actingAs($admin)->post(route('harvest-records.store'), [
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $plannedCycle->id,
            'harvest_date' => '2026-07-01',
            'quantity' => '15',
            'unit' => HarvestRecord::UNIT_TONS,
        ])->assertSessionHasErrors('cropping_cycle_id');

        $activeCycle = CroppingCycle::factory()->create([
            'farm_plot_id' => $plot->id,
            'planting_date' => '2026-04-01',
            'expected_harvest_date' => '2027-03-01',
            'status' => CroppingCycle::STATUS_ACTIVE,
        ]);

        $this->actingAs($admin)->post(route('harvest-records.store'), [
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $activeCycle->id,
            'harvest_date' => '2026-03-15',
            'quantity' => '15',
            'unit' => HarvestRecord::UNIT_TONS,
        ])->assertSessionHasErrors('harvest_date');

        $this->assertDatabaseCount('harvest_records', 0);
    }
}
