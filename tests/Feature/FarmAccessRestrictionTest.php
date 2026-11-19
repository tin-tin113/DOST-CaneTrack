<?php

namespace Tests\Feature;

use App\Models\CroppingCycle;
use App\Models\CultivationActivity;
use App\Models\Farm;
use App\Models\FarmPlot;
use App\Models\HarvestRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmAccessRestrictionTest extends TestCase
{
    use RefreshDatabase;

    public function test_recordkeeper_can_only_access_assigned_farms_and_is_blocked_from_unassigned_records(): void
    {
        $recordkeeper = User::factory()->recordkeeper()->create();

        $assignedFarm = Farm::factory()->create(['name' => 'Assigned Talisay Farm']);
        $unassignedFarm = Farm::factory()->create(['name' => 'Restricted Bago Farm']);

        $recordkeeper->assignedFarms()->attach($assignedFarm->id, ['assigned_at' => now()]);

        $assignedPlot = FarmPlot::factory()->create(['farm_id' => $assignedFarm->id, 'name' => 'Assigned Plot A']);
        $unassignedPlot = FarmPlot::factory()->create(['farm_id' => $unassignedFarm->id, 'name' => 'Restricted Plot B']);

        $assignedCycle = CroppingCycle::factory()->create(['farm_plot_id' => $assignedPlot->id]);
        $unassignedCycle = CroppingCycle::factory()->create(['farm_plot_id' => $unassignedPlot->id]);

        $unassignedActivity = CultivationActivity::factory()->create([
            'farm_plot_id' => $unassignedPlot->id,
            'cropping_cycle_id' => $unassignedCycle->id,
        ]);

        $unassignedHarvest = HarvestRecord::factory()->create([
            'farm_plot_id' => $unassignedPlot->id,
            'cropping_cycle_id' => $unassignedCycle->id,
            'quantity' => 75,
            'unit' => HarvestRecord::UNIT_TONS,
        ]);

        // Can view assigned farm & plot, forbidden on unassigned farm & plot
        $this->actingAs($recordkeeper)->get(route('farms.show', $assignedFarm))->assertOk();
        $this->actingAs($recordkeeper)->get(route('farms.show', $unassignedFarm))->assertForbidden();
        $this->actingAs($recordkeeper)->get(route('farm-plots.show', $unassignedPlot))->assertForbidden();

        // Cannot create/edit/delete Farmers, Farms, Plots, or Cropping Cycles
        $this->actingAs($recordkeeper)->get(route('farmers.create'))->assertForbidden();
        $this->actingAs($recordkeeper)->get(route('farms.create'))->assertForbidden();
        $this->actingAs($recordkeeper)->get(route('cropping-cycles.create'))->assertForbidden();

        // Can create cultivation activity on ASSIGNED plot
        $this->actingAs($recordkeeper)->post(route('cultivation-activities.store'), [
            'farm_plot_id' => $assignedPlot->id,
            'cropping_cycle_id' => $assignedCycle->id,
            'activity_type' => CultivationActivity::TYPE_WEEDING,
            'activity_date' => '2026-04-01',
            'description' => 'Assigned farm weeding',
            'responsible_person' => 'Worker 1',
        ])->assertRedirect(route('cultivation-activities.index'));

        // Cannot submit cultivation activity targeting UNASSIGNED plot
        $this->actingAs($recordkeeper)->post(route('cultivation-activities.store'), [
            'farm_plot_id' => $unassignedPlot->id,
            'cropping_cycle_id' => $unassignedCycle->id,
            'activity_type' => CultivationActivity::TYPE_WEEDING,
            'activity_date' => '2026-04-01',
            'description' => 'Unauthorized cross-farm attempt',
            'responsible_person' => 'Intruder',
        ])->assertSessionHasErrors('farm_plot_id');

        // Cannot view/edit/delete unassigned activity or harvest
        $this->actingAs($recordkeeper)->get(route('cultivation-activities.show', $unassignedActivity))->assertForbidden();
        $this->actingAs($recordkeeper)->delete(route('cultivation-activities.destroy', $unassignedActivity))->assertForbidden();
        $this->actingAs($recordkeeper)->get(route('harvest-records.show', $unassignedHarvest))->assertForbidden();

        // Farm index only lists assigned farm, never the restricted farm
        $this->actingAs($recordkeeper)
            ->get(route('farms.index'))
            ->assertOk()
            ->assertSee('Assigned Talisay Farm')
            ->assertDontSee('Restricted Bago Farm');
    }
}
