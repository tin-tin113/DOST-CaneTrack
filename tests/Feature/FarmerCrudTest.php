<?php

namespace Tests\Feature;

use App\Models\Farm;
use App\Models\Farmer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmerCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_view_update_and_delete_farmer(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('farmers.store'), [
            'farmer_code' => 'FRM-9001',
            'full_name' => 'Juan Dela Cruz',
            'contact_number' => '09181234567',
            'address_barangay' => 'Hacienda Mana-ul, Brgy. Matab-ang, Talisay City, Negros Occidental',
            'registration_date' => '2026-01-15',
            'status' => Farmer::STATUS_ACTIVE,
            'notes' => 'Test smallholder farmer',
        ]);

        $farmer = Farmer::query()->where('farmer_code', 'FRM-9001')->firstOrFail();
        $response->assertRedirect(route('farmers.show', $farmer));

        $this->actingAs($admin)
            ->get(route('farmers.index', ['search' => 'Juan']))
            ->assertOk()
            ->assertSee('Juan Dela Cruz');

        $this->actingAs($admin)
            ->put(route('farmers.update', $farmer), [
                'farmer_code' => 'FRM-9001',
                'full_name' => 'Juan M. Dela Cruz',
                'contact_number' => '09189999999',
                'address_barangay' => 'Hacienda Mana-ul, Brgy. Matab-ang, Talisay City, Negros Occidental',
                'registration_date' => '2026-01-15',
                'status' => Farmer::STATUS_INACTIVE,
                'notes' => 'Updated notes',
            ])
            ->assertRedirect(route('farmers.show', $farmer));

        $this->assertSame('Juan M. Dela Cruz', $farmer->fresh()->full_name);

        $this->actingAs($admin)
            ->delete(route('farmers.destroy', $farmer))
            ->assertRedirect(route('farmers.index'));

        $this->assertDatabaseMissing('farmers', ['id' => $farmer->id]);
    }

    public function test_farmer_with_linked_farms_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $farmer = Farmer::factory()->create();
        Farm::factory()->create(['farmer_id' => $farmer->id]);

        $this->actingAs($admin)
            ->delete(route('farmers.destroy', $farmer))
            ->assertRedirect(route('farmers.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('farmers', ['id' => $farmer->id]);
    }
}
