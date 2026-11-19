<?php

namespace Tests\Feature;

use App\Models\AgriculturalInput;
use App\Models\CroppingCycle;
use App\Models\FarmPlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgriculturalInputCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_input_total_cost_is_automatically_calculated_on_create_and_update(): void
    {
        $admin = User::factory()->admin()->create();
        $plot = FarmPlot::factory()->create();
        $cycle = CroppingCycle::factory()->create(['farm_plot_id' => $plot->id]);

        $this->actingAs($admin)->post(route('agricultural-inputs.store'), [
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'input_name' => 'Urea (46-0-0)',
            'input_category' => AgriculturalInput::CATEGORY_FERTILIZER,
            'quantity' => '12.500',
            'unit' => 'bags',
            'unit_cost' => '1520.50',
            'date_used' => '2026-03-10',
        ])->assertRedirect(route('agricultural-inputs.index'));

        $input = AgriculturalInput::query()->firstOrFail();
        // 12.500 * 1520.50 = 19006.25
        $this->assertSame('19006.25', (string) $input->total_cost);

        $this->actingAs($admin)->put(route('agricultural-inputs.update', $input), [
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'input_name' => 'Urea (46-0-0)',
            'input_category' => AgriculturalInput::CATEGORY_FERTILIZER,
            'quantity' => '10',
            'unit' => 'bags',
            'unit_cost' => '1600.00',
            'date_used' => '2026-03-10',
        ])->assertRedirect(route('agricultural-inputs.index'));

        $this->assertSame('16000.00', (string) $input->fresh()->total_cost);
    }

    public function test_negative_quantity_and_negative_unit_cost_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $plot = FarmPlot::factory()->create();
        $cycle = CroppingCycle::factory()->create(['farm_plot_id' => $plot->id]);

        $this->actingAs($admin)->post(route('agricultural-inputs.store'), [
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'input_name' => 'Invalid Negative Input',
            'input_category' => AgriculturalInput::CATEGORY_FERTILIZER,
            'quantity' => '-5',
            'unit' => 'bags',
            'unit_cost' => '-100',
            'date_used' => '2026-03-10',
        ])->assertSessionHasErrors(['quantity', 'unit_cost']);

        $this->assertDatabaseCount('agricultural_inputs', 0);
    }
}
