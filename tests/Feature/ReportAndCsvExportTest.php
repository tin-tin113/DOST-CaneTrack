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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportAndCsvExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_filter_correctly_and_export_valid_csv_matching_database(): void
    {
        $admin = User::factory()->admin()->create();
        $farmerA = Farmer::factory()->create(['full_name' => 'Roberto Magalona']);
        $farmerB = Farmer::factory()->create(['full_name' => 'Danilo Lacson']);

        $farmA = Farm::factory()->create(['farmer_id' => $farmerA->id, 'name' => 'Talisay Farm']);
        $farmB = Farm::factory()->create(['farmer_id' => $farmerB->id, 'name' => 'Bago Farm']);

        $plotA = FarmPlot::factory()->create(['farm_id' => $farmA->id, 'plot_code' => 'PLT-101', 'name' => 'North Block']);
        $plotB = FarmPlot::factory()->create(['farm_id' => $farmB->id, 'plot_code' => 'PLT-202', 'name' => 'South Block']);

        $cycleA = CroppingCycle::factory()->create(['farm_plot_id' => $plotA->id, 'cycle_code' => 'CYC-101']);
        $cycleB = CroppingCycle::factory()->create(['farm_plot_id' => $plotB->id, 'cycle_code' => 'CYC-202']);

        CultivationActivity::factory()->create([
            'farm_plot_id' => $plotA->id,
            'cropping_cycle_id' => $cycleA->id,
            'activity_type' => CultivationActivity::TYPE_PLANTING,
            'activity_date' => '2026-02-10',
            'description' => 'Planting North Block',
        ]);

        AgriculturalInput::query()->create([
            'farm_plot_id' => $plotA->id,
            'cropping_cycle_id' => $cycleA->id,
            'recorded_by' => $admin->id,
            'input_name' => 'Urea Fertilizer',
            'input_category' => AgriculturalInput::CATEGORY_FERTILIZER,
            'quantity' => 10,
            'unit' => 'bags',
            'unit_cost' => 1500,
            'date_used' => '2026-02-15',
        ]);

        ProductionExpense::query()->create([
            'farm_plot_id' => $plotA->id,
            'cropping_cycle_id' => $cycleA->id,
            'recorded_by' => $admin->id,
            'category' => ProductionExpense::CATEGORY_LABOR,
            'description' => 'Weeding labor',
            'amount' => 5000,
            'expense_date' => '2026-02-20',
        ]);

        HarvestRecord::query()->create([
            'farm_plot_id' => $plotA->id,
            'cropping_cycle_id' => $cycleA->id,
            'recorded_by' => $admin->id,
            'harvest_date' => '2026-03-01',
            'quantity' => 40,
            'unit' => HarvestRecord::UNIT_TONS,
            'remarks' => '=SUM(A1:A2) formula injection test',
        ]);

        HarvestRecord::query()->create([
            'farm_plot_id' => $plotB->id,
            'cropping_cycle_id' => $cycleB->id,
            'recorded_by' => $admin->id,
            'harvest_date' => '2026-03-05',
            'quantity' => 25,
            'unit' => HarvestRecord::UNIT_TONS,
        ]);

        // Verify all 8 report views load cleanly
        foreach (['summary', 'farmers', 'plots', 'cycles', 'activities', 'inputs', 'expenses', 'harvests'] as $type) {
            $this->actingAs($admin)->get(route('reports.index', ['type' => $type]))->assertOk();
            $this->actingAs($admin)->get(route('reports.print', ['type' => $type]))->assertOk();
        }

        // Filter harvests by Farmer A and download CSV
        $csvResponse = $this->actingAs($admin)->get(route('reports.csv', [
            'type' => 'harvests',
            'farmer_id' => $farmerA->id,
        ]));

        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));

        $content = $csvResponse->streamedContent();
        $this->assertStringContainsString('CYC-101', $content);
        $this->assertStringContainsString('40000.000', $content);
        $this->assertStringNotContainsString('CYC-202', $content);
        // Verify CSV formula injection sanitization prefixes '=' with a single quote
        $this->assertStringContainsString("'=SUM(A1:A2)", $content);
    }
}
