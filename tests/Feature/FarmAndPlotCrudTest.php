<?php

namespace Tests\Feature;

use App\Models\CroppingCycle;
use App\Models\Farm;
use App\Models\Farmer;
use App\Models\FarmPlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmAndPlotCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_farm_and_plot(): void
    {
        $admin = User::factory()->admin()->create();
        $farmer = Farmer::factory()->create();
        $recordkeeper = User::factory()->recordkeeper()->create();

        $this->actingAs($admin)->post(route('farms.store'), [
            'farm_code' => 'FARM-701',
            'farmer_id' => $farmer->id,
            'name' => 'Hacienda Mana-ul Small Farm',
            'location' => 'Hacienda Mana-ul, Brgy. Matab-ang, Talisay City, Negros Occidental',
            'total_area_hectares' => '4.50',
            'status' => Farm::STATUS_ACTIVE,
            'recordkeeper_ids' => [$recordkeeper->id],
        ])->assertRedirect();

        $farm = Farm::query()->where('farm_code', 'FARM-701')->firstOrFail();
        $this->assertTrue($recordkeeper->canAccessFarm($farm->id));

        $this->actingAs($admin)->post(route('farm-plots.store'), [
            'farm_id' => $farm->id,
            'plot_code' => 'PLT-701',
            'name' => 'East Slope Block 1',
            'area_hectares' => '2.25',
            'sugarcane_variety' => 'Phil 2009-1969',
            'status' => FarmPlot::STATUS_ACTIVE,
        ])->assertRedirect();

        $plot = FarmPlot::query()->where('plot_code', 'PLT-701')->firstOrFail();
        $this->assertSame('2.25', (string) $plot->area_hectares);

        // Cannot delete farm while it has a plot
        $this->actingAs($admin)
            ->delete(route('farms.destroy', $farm))
            ->assertSessionHas('error');

        // Delete plot then delete farm
        $this->actingAs($admin)
            ->delete(route('farm-plots.destroy', $plot))
            ->assertRedirect(route('farms.index'));
        $this->assertDatabaseMissing('farm_plots', ['id' => $plot->id]);

        $this->actingAs($admin)
            ->delete(route('farms.destroy', $farm))
            ->assertRedirect(route('farms.index'));
        $this->assertDatabaseMissing('farms', ['id' => $farm->id]);
    }

    public function test_plot_with_cropping_cycle_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $plot = FarmPlot::factory()->create();
        CroppingCycle::factory()->create(['farm_plot_id' => $plot->id]);

        $this->actingAs($admin)
            ->delete(route('farm-plots.destroy', $plot))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('farm_plots', ['id' => $plot->id]);
    }

    public function test_plot_area_cannot_exceed_parent_farm_total_area(): void
    {
        $admin = User::factory()->admin()->create();
        $farm = Farm::factory()->create(['total_area_hectares' => '5.00']);
        FarmPlot::factory()->create(['farm_id' => $farm->id, 'area_hectares' => '3.50']);

        $this->actingAs($admin)->post(route('farm-plots.store'), [
            'farm_id' => $farm->id,
            'plot_code' => 'PLT-OVER',
            'name' => 'Oversized Block',
            'area_hectares' => '2.00',
            'status' => FarmPlot::STATUS_ACTIVE,
        ])->assertSessionHasErrors('area_hectares');

        $this->assertDatabaseMissing('farm_plots', ['plot_code' => 'PLT-OVER']);
    }
}
