<?php

namespace Tests\Feature;

use App\Models\CroppingCycle;
use App\Models\FarmPlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CroppingCycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_cropping_cycle(): void
    {
        $admin = User::factory()->admin()->create();
        $plot = FarmPlot::factory()->create();

        $this->actingAs($admin)->post(route('cropping-cycles.store'), [
            'farm_plot_id' => $plot->id,
            'cycle_code' => 'CYC-2026-901',
            'cycle_name' => 'CY 2026-2027 Plant Cane Test',
            'crop_type' => 'Plant Cane',
            'planting_date' => '2026-02-01',
            'expected_harvest_date' => '2027-01-15',
            'status' => CroppingCycle::STATUS_ACTIVE,
        ])->assertRedirect();

        $cycle = CroppingCycle::query()->where('cycle_code', 'CYC-2026-901')->firstOrFail();

        $this->actingAs($admin)->put(route('cropping-cycles.update', $cycle), [
            'farm_plot_id' => $plot->id,
            'cycle_code' => 'CYC-2026-901',
            'cycle_name' => 'CY 2026-2027 Plant Cane Updated',
            'crop_type' => 'Plant Cane',
            'planting_date' => '2026-02-01',
            'expected_harvest_date' => '2027-01-15',
            'actual_harvest_date' => '2027-01-20',
            'status' => CroppingCycle::STATUS_HARVESTED,
        ])->assertRedirect(route('cropping-cycles.show', $cycle));

        $this->assertSame(CroppingCycle::STATUS_HARVESTED, $cycle->fresh()->status);
    }

    public function test_expected_harvest_date_cannot_precede_planting_date(): void
    {
        $admin = User::factory()->admin()->create();
        $plot = FarmPlot::factory()->create();

        $this->actingAs($admin)->post(route('cropping-cycles.store'), [
            'farm_plot_id' => $plot->id,
            'cycle_code' => 'CYC-BAD-01',
            'cycle_name' => 'Invalid Dates Cycle',
            'planting_date' => '2026-06-01',
            'expected_harvest_date' => '2026-05-01',
            'status' => CroppingCycle::STATUS_PLANNED,
        ])->assertSessionHasErrors('expected_harvest_date');

        $this->assertDatabaseMissing('cropping_cycles', ['cycle_code' => 'CYC-BAD-01']);
    }
}
