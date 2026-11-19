<?php

namespace Tests\Feature;

use App\Models\CroppingCycle;
use App\Models\CultivationActivity;
use App\Models\FarmPlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CultivationActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_perform_crud_on_cultivation_activities(): void
    {
        $admin = User::factory()->admin()->create();
        $plot = FarmPlot::factory()->create();
        $cycle = CroppingCycle::factory()->create(['farm_plot_id' => $plot->id]);

        $this->actingAs($admin)->post(route('cultivation-activities.store'), [
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'activity_type' => CultivationActivity::TYPE_WEEDING,
            'activity_date' => '2026-04-10',
            'description' => 'Manual inter-row weeding completed.',
            'responsible_person' => 'Ramon Reyes',
            'remarks' => 'Clear furrows',
        ])->assertRedirect(route('cultivation-activities.index'));

        $activity = CultivationActivity::query()->firstOrFail();

        $this->actingAs($admin)->put(route('cultivation-activities.update', $activity), [
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'activity_type' => CultivationActivity::TYPE_IRRIGATION,
            'activity_date' => '2026-04-11',
            'description' => 'Furrow irrigation applied.',
            'responsible_person' => 'Ramon Reyes',
        ])->assertRedirect(route('cultivation-activities.index'));

        $this->assertSame(CultivationActivity::TYPE_IRRIGATION, $activity->fresh()->activity_type);

        $this->actingAs($admin)
            ->delete(route('cultivation-activities.destroy', $activity))
            ->assertRedirect(route('cultivation-activities.index'));

        $this->assertDatabaseMissing('cultivation_activities', ['id' => $activity->id]);
    }

    public function test_cultivation_activity_rejects_cycle_belonging_to_different_plot(): void
    {
        $admin = User::factory()->admin()->create();
        $plotA = FarmPlot::factory()->create();
        $plotB = FarmPlot::factory()->create();
        $cycleB = CroppingCycle::factory()->create(['farm_plot_id' => $plotB->id]);

        $this->actingAs($admin)->post(route('cultivation-activities.store'), [
            'farm_plot_id' => $plotA->id,
            'cropping_cycle_id' => $cycleB->id,
            'activity_type' => CultivationActivity::TYPE_PLANTING,
            'activity_date' => '2026-04-10',
            'description' => 'Mismatched cycle test',
            'responsible_person' => 'Worker A',
        ])->assertSessionHasErrors('cropping_cycle_id');

        $this->assertDatabaseCount('cultivation_activities', 0);
    }

    public function test_other_activity_type_requires_custom_name_and_clears_when_changed(): void
    {
        $admin = User::factory()->admin()->create();
        $plot = FarmPlot::factory()->create();
        $cycle = CroppingCycle::factory()->create(['farm_plot_id' => $plot->id]);

        // Missing other_activity_name when type is "other" must fail validation
        $this->actingAs($admin)->post(route('cultivation-activities.store'), [
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'activity_type' => CultivationActivity::TYPE_OTHER,
            'activity_date' => '2026-04-12',
            'description' => 'Custom field work',
            'responsible_person' => 'Ramon Reyes',
        ])->assertSessionHasErrors('other_activity_name');

        // Providing other_activity_name succeeds and formats label cleanly
        $this->actingAs($admin)->post(route('cultivation-activities.store'), [
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'activity_type' => CultivationActivity::TYPE_OTHER,
            'other_activity_name' => 'Stubble Shaving',
            'activity_date' => '2026-04-12',
            'description' => 'Shaved ratoon cane stubbles uniformly.',
            'responsible_person' => 'Ramon Reyes',
        ])->assertRedirect(route('cultivation-activities.index'));

        $activity = CultivationActivity::query()->firstOrFail();
        $this->assertSame('Stubble Shaving', $activity->other_activity_name);
        $this->assertSame('Other: Stubble Shaving', $activity->activityTypeLabel());

        // Switching away from "other" clears other_activity_name
        $this->actingAs($admin)->put(route('cultivation-activities.update', $activity), [
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'activity_type' => CultivationActivity::TYPE_WEEDING,
            'other_activity_name' => 'Stubble Shaving',
            'activity_date' => '2026-04-12',
            'description' => 'Updated to weeding.',
            'responsible_person' => 'Ramon Reyes',
        ])->assertRedirect(route('cultivation-activities.index'));

        $this->assertNull($activity->fresh()->other_activity_name);
    }
}
