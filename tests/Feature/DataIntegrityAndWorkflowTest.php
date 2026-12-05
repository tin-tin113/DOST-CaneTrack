<?php

namespace Tests\Feature;

use App\Models\AgriculturalInput;
use App\Models\CroppingCycle;
use App\Models\CultivationActivity;
use App\Models\Farm;
use App\Models\Farmer;
use App\Models\FarmPlot;
use App\Models\HarvestRecord;
use App\Models\ProductionExpense;
use App\Models\User;
use App\Services\ProductionMetricsService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataIntegrityAndWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_input_with_linked_expenses_cannot_be_deleted_or_reassigned(): void
    {
        $admin = User::factory()->admin()->create();
        $plotA = FarmPlot::factory()->create();
        $plotB = FarmPlot::factory()->create();
        $cycleA = CroppingCycle::factory()->create(['farm_plot_id' => $plotA->id, 'status' => CroppingCycle::STATUS_ACTIVE]);
        $cycleB = CroppingCycle::factory()->create(['farm_plot_id' => $plotB->id, 'status' => CroppingCycle::STATUS_ACTIVE]);

        $input = AgriculturalInput::query()->create([
            'farm_plot_id' => $plotA->id,
            'cropping_cycle_id' => $cycleA->id,
            'recorded_by' => $admin->id,
            'input_name' => 'Urea 46-0-0',
            'input_category' => AgriculturalInput::CATEGORY_FERTILIZER,
            'quantity' => '10.000',
            'unit' => 'bags',
            'unit_cost' => '1500.00',
            'date_used' => '2026-03-10',
        ]);

        ProductionExpense::query()->create([
            'farm_plot_id' => $plotA->id,
            'cropping_cycle_id' => $cycleA->id,
            'agricultural_input_id' => $input->id,
            'recorded_by' => $admin->id,
            'category' => ProductionExpense::CATEGORY_FERTILIZER,
            'description' => 'Linked Urea Receipt',
            'amount' => '15000.00',
            'expense_date' => '2026-03-10',
        ]);

        // Deleting input with linked expense must be blocked
        $this->actingAs($admin)
            ->delete(route('agricultural-inputs.destroy', $input))
            ->assertRedirect(route('agricultural-inputs.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('agricultural_inputs', ['id' => $input->id]);

        // Moving linked input to another plot/cycle must be rejected
        $this->actingAs($admin)->put(route('agricultural-inputs.update', $input), [
            'farm_plot_id' => $plotB->id,
            'cropping_cycle_id' => $cycleB->id,
            'input_name' => 'Urea 46-0-0',
            'input_category' => AgriculturalInput::CATEGORY_FERTILIZER,
            'quantity' => '10.000',
            'unit' => 'bags',
            'unit_cost' => '1500.00',
            'date_used' => '2026-03-10',
        ])->assertSessionHasErrors(['farm_plot_id', 'cropping_cycle_id']);
    }

    public function test_cropping_cycle_guards_plot_reassignment_dates_status_and_closed_writes(): void
    {
        $admin = User::factory()->admin()->create();
        $activePlot = FarmPlot::factory()->create(['status' => FarmPlot::STATUS_ACTIVE]);
        $otherPlot = FarmPlot::factory()->create(['status' => FarmPlot::STATUS_ACTIVE]);
        $fallowPlot = FarmPlot::factory()->create(['status' => FarmPlot::STATUS_FALLOW]);

        // Cannot create an active cycle on a fallow plot
        $this->actingAs($admin)->post(route('cropping-cycles.store'), [
            'farm_plot_id' => $fallowPlot->id,
            'cycle_code' => 'CYC-FALLOW-1',
            'cycle_name' => 'Fallow Plot Cycle',
            'crop_type' => 'Plant Cane',
            'planting_date' => '2026-02-01',
            'expected_harvest_date' => '2027-01-15',
            'status' => CroppingCycle::STATUS_ACTIVE,
        ])->assertSessionHasErrors('status');

        // Cannot set actual_harvest_date on a Planned cycle
        $this->actingAs($admin)->post(route('cropping-cycles.store'), [
            'farm_plot_id' => $activePlot->id,
            'cycle_code' => 'CYC-PLAN-1',
            'cycle_name' => 'Planned With Actual Harvest',
            'crop_type' => 'Plant Cane',
            'planting_date' => '2026-02-01',
            'expected_harvest_date' => '2027-01-15',
            'actual_harvest_date' => '2027-01-16',
            'status' => CroppingCycle::STATUS_PLANNED,
        ])->assertSessionHasErrors('actual_harvest_date');

        $cycle = CroppingCycle::factory()->create([
            'farm_plot_id' => $activePlot->id,
            'planting_date' => '2026-01-10',
            'expected_harvest_date' => '2026-12-10',
            'status' => CroppingCycle::STATUS_ACTIVE,
        ]);

        // Cannot create a second active cycle on the same plot
        $this->actingAs($admin)->post(route('cropping-cycles.store'), [
            'farm_plot_id' => $activePlot->id,
            'cycle_code' => 'CYC-DUP-ACT',
            'cycle_name' => 'Duplicate Active Cycle',
            'crop_type' => 'Ratoon 1',
            'planting_date' => '2026-03-01',
            'expected_harvest_date' => '2027-02-01',
            'status' => CroppingCycle::STATUS_ACTIVE,
        ])->assertSessionHasErrors('status');

        HarvestRecord::query()->create([
            'farm_plot_id' => $activePlot->id,
            'cropping_cycle_id' => $cycle->id,
            'recorded_by' => $admin->id,
            'harvest_date' => '2026-11-15',
            'quantity' => '45.000',
            'unit' => HarvestRecord::UNIT_TONS,
        ]);

        // Cannot reassign plot, revert to Planned, or move planting_date after harvest_date
        $this->actingAs($admin)->put(route('cropping-cycles.update', $cycle), [
            'farm_plot_id' => $otherPlot->id,
            'cycle_code' => $cycle->cycle_code,
            'cycle_name' => $cycle->cycle_name,
            'crop_type' => 'Plant Cane',
            'planting_date' => '2026-11-20',
            'expected_harvest_date' => '2027-01-10',
            'status' => CroppingCycle::STATUS_PLANNED,
        ])->assertSessionHasErrors(['farm_plot_id', 'planting_date', 'status']);

        // Mark cycle Closed and verify child modules reject writes
        $cycle->update(['status' => CroppingCycle::STATUS_CLOSED]);

        $this->actingAs($admin)->post(route('cultivation-activities.store'), [
            'farm_plot_id' => $activePlot->id,
            'cropping_cycle_id' => $cycle->id,
            'activity_type' => CultivationActivity::TYPE_WEEDING,
            'activity_date' => '2026-11-16',
            'description' => 'Attempt on closed cycle',
            'responsible_person' => 'Ramon Reyes',
        ])->assertSessionHasErrors('cropping_cycle_id');

        $this->actingAs($admin)->post(route('agricultural-inputs.store'), [
            'farm_plot_id' => $activePlot->id,
            'cropping_cycle_id' => $cycle->id,
            'input_name' => 'Urea',
            'input_category' => AgriculturalInput::CATEGORY_FERTILIZER,
            'quantity' => '5',
            'unit' => 'bags',
            'unit_cost' => '1500',
            'date_used' => '2026-11-16',
        ])->assertSessionHasErrors('cropping_cycle_id');

        $this->actingAs($admin)->post(route('production-expenses.store'), [
            'farm_plot_id' => $activePlot->id,
            'cropping_cycle_id' => $cycle->id,
            'category' => ProductionExpense::CATEGORY_LABOR,
            'description' => 'Expense on closed cycle',
            'amount' => '1000',
            'expense_date' => '2026-11-16',
        ])->assertSessionHasErrors('cropping_cycle_id');

        $this->actingAs($admin)->post(route('harvest-records.store'), [
            'farm_plot_id' => $activePlot->id,
            'cropping_cycle_id' => $cycle->id,
            'harvest_date' => '2026-11-16',
            'quantity' => '10',
            'unit' => HarvestRecord::UNIT_TONS,
        ])->assertSessionHasErrors('cropping_cycle_id');
    }

    public function test_farm_total_area_cannot_be_reduced_below_existing_plots_and_assigned_at_is_preserved(): void
    {
        $admin = User::factory()->admin()->create();
        $farmer = Farmer::factory()->create();
        $rk = User::factory()->recordkeeper()->create();
        $farm = Farm::factory()->create([
            'farmer_id' => $farmer->id,
            'total_area_hectares' => '5.00',
        ]);
        FarmPlot::factory()->create(['farm_id' => $farm->id, 'area_hectares' => '2.50']);
        FarmPlot::factory()->create(['farm_id' => $farm->id, 'area_hectares' => '1.75']);

        $originalAssignedAt = now()->subDays(14)->startOfSecond();
        $farm->assignedUsers()->attach($rk->id, ['assigned_at' => $originalAssignedAt]);

        // Shrinking below 4.25 ha must fail
        $this->actingAs($admin)->put(route('farms.update', $farm), [
            'farm_code' => $farm->farm_code,
            'farmer_id' => $farmer->id,
            'name' => $farm->name,
            'location' => $farm->location,
            'total_area_hectares' => '4.00',
            'status' => Farm::STATUS_ACTIVE,
            'recordkeeper_ids' => [$rk->id],
        ])->assertSessionHasErrors('total_area_hectares');

        // Rejects assigning an admin ID in recordkeeper_ids
        $this->actingAs($admin)->put(route('farms.update', $farm), [
            'farm_code' => $farm->farm_code,
            'farmer_id' => $farmer->id,
            'name' => $farm->name,
            'location' => $farm->location,
            'total_area_hectares' => '5.00',
            'status' => Farm::STATUS_ACTIVE,
            'recordkeeper_ids' => [$admin->id],
        ])->assertSessionHasErrors('recordkeeper_ids.0');

        // Valid update preserves original assigned_at timestamp
        $this->actingAs($admin)->put(route('farms.update', $farm), [
            'farm_code' => $farm->farm_code,
            'farmer_id' => $farmer->id,
            'name' => $farm->name.' Updated',
            'location' => $farm->location,
            'total_area_hectares' => '5.00',
            'status' => Farm::STATUS_ACTIVE,
            'recordkeeper_ids' => [$rk->id],
        ])->assertRedirect(route('farms.show', $farm));

        $pivotTimestamp = $farm->fresh()->assignedUsers()->first()->pivot->assigned_at;
        $this->assertSame($originalAssignedAt->toDateTimeString(), (string) $pivotTimestamp);
    }

    public function test_numeric_overflow_is_rejected_by_validation(): void
    {
        $admin = User::factory()->admin()->create();
        $plot = FarmPlot::factory()->create();
        $cycle = CroppingCycle::factory()->create(['farm_plot_id' => $plot->id, 'status' => CroppingCycle::STATUS_ACTIVE]);

        // Total cost overflow: 5,000,000 * 500,000 > 999,999,999,999.99
        $this->actingAs($admin)->post(route('agricultural-inputs.store'), [
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'input_name' => 'Overflow Input',
            'input_category' => AgriculturalInput::CATEGORY_FERTILIZER,
            'quantity' => '5000000',
            'unit' => 'bags',
            'unit_cost' => '500000',
            'date_used' => '2026-03-10',
        ])->assertSessionHasErrors('unit_cost');

        // Harvest kg overflow: 200,000,000 tons = 200,000,000,000 kg > decimal(14,3)
        $this->actingAs($admin)->post(route('harvest-records.store'), [
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'harvest_date' => '2026-12-01',
            'quantity' => '200000000',
            'unit' => HarvestRecord::UNIT_TONS,
        ])->assertSessionHasErrors('quantity');

        // Harvest quantity overflow: 5,000,000,000 kg > decimal(12,3)
        $this->actingAs($admin)->post(route('harvest-records.store'), [
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'harvest_date' => '2026-12-01',
            'quantity' => '5000000000',
            'unit' => HarvestRecord::UNIT_KG,
        ])->assertSessionHasErrors('quantity');
    }

    public function test_recordkeeper_sees_scoped_farmer_counts_and_filtered_summary_totals_match_table(): void
    {
        $admin = User::factory()->admin()->create();
        $rk = User::factory()->recordkeeper()->create();
        $farmer = Farmer::factory()->create(['full_name' => 'Scoped Planter']);

        $assignedFarm = Farm::factory()->create(['farmer_id' => $farmer->id]);
        $unassignedFarm = Farm::factory()->create(['farmer_id' => $farmer->id]);
        $rk->assignedFarms()->attach($assignedFarm->id, ['assigned_at' => now()]);

        $assignedPlot = FarmPlot::factory()->create(['farm_id' => $assignedFarm->id]);
        FarmPlot::factory()->create(['farm_id' => $unassignedFarm->id]);
        FarmPlot::factory()->create(['farm_id' => $unassignedFarm->id]);

        $this->actingAs($rk)
            ->get(route('farmers.index'))
            ->assertOk()
            ->assertSee('1 farm(s) / 1 plot(s)')
            ->assertDontSee('2 farm(s)');

        $cycle = CroppingCycle::factory()->create([
            'farm_plot_id' => $assignedPlot->id,
            'planting_date' => '2026-01-10',
            'status' => CroppingCycle::STATUS_ACTIVE,
        ]);

        ProductionExpense::query()->create([
            'farm_plot_id' => $assignedPlot->id,
            'cropping_cycle_id' => $cycle->id,
            'recorded_by' => $admin->id,
            'category' => ProductionExpense::CATEGORY_LABOR,
            'description' => 'Tractor plowing',
            'amount' => '12000.00',
            'expense_date' => '2026-02-01',
        ]);
        ProductionExpense::query()->create([
            'farm_plot_id' => $assignedPlot->id,
            'cropping_cycle_id' => $cycle->id,
            'recorded_by' => $admin->id,
            'category' => ProductionExpense::CATEGORY_LABOR,
            'description' => 'Weeding wages',
            'amount' => '4500.00',
            'expense_date' => '2026-02-05',
        ]);

        HarvestRecord::query()->create([
            'farm_plot_id' => $assignedPlot->id,
            'cropping_cycle_id' => $cycle->id,
            'recorded_by' => $admin->id,
            'harvest_date' => '2026-10-01',
            'quantity' => '20.000',
            'unit' => HarvestRecord::UNIT_TONS,
            'remarks' => 'Truck A',
        ]);
        HarvestRecord::query()->create([
            'farm_plot_id' => $assignedPlot->id,
            'cropping_cycle_id' => $cycle->id,
            'recorded_by' => $admin->id,
            'harvest_date' => '2026-10-02',
            'quantity' => '5000.000',
            'unit' => HarvestRecord::UNIT_KG,
            'remarks' => 'Truck B',
        ]);

        /** @var ProductionMetricsService $metrics */
        $metrics = app(ProductionMetricsService::class);
        $expenseFiltered = $metrics->getExpenseSummary($admin, ['search' => 'Tractor']);
        $this->assertSame('12000.00', $expenseFiltered['direct_expenses']);

        $harvestUnitFiltered = $metrics->getHarvestSummary($admin, ['unit' => HarvestRecord::UNIT_KG]);
        $this->assertSame('5000.000', $harvestUnitFiltered['total_kg']);

        $harvestSearchFiltered = $metrics->getHarvestSummary($admin, ['search' => 'Truck A']);
        $this->assertSame('20000.000', $harvestSearchFiltered['total_kg']);
    }

    public function test_crop_type_label_and_chart_categories_localize_and_demo_seeder_succeeds(): void
    {
        $this->seed(DemoDataSeeder::class);

        $cycle = CroppingCycle::query()->where('crop_type', 'Ratoon 1')->firstOrFail();
        app()->setLocale('en');
        $this->assertSame('1st Ratoon', $cycle->cropTypeLabel());

        app()->setLocale('hil');
        $this->assertSame('Una nga Suli (1st Ratoon)', $cycle->cropTypeLabel());

        $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();
        /** @var ProductionMetricsService $metrics */
        $metrics = app(ProductionMetricsService::class);
        $summaryHil = $metrics->getExpenseSummary($admin);
        $labels = array_column($summaryHil['by_category'], 'label');
        $this->assertContains('Materyales: Abono (Fertilizer)', $labels);
        app()->setLocale('en');
    }
}
