<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_active_admin_can_login_and_logout(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin.test@canetrack.local',
            'password' => Hash::make('SecretPass123'),
        ]);

        $this->post(route('login.store'), [
            'email' => 'admin.test@canetrack.local',
            'password' => 'SecretPass123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);

        $this->get(route('dashboard'))->assertOk();

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->recordkeeper()->inactive()->create([
            'email' => 'inactive@canetrack.local',
            'password' => Hash::make('SecretPass123'),
        ]);

        $this->post(route('login.store'), [
            'email' => 'inactive@canetrack.local',
            'password' => 'SecretPass123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_deactivated_logged_in_user_is_logged_out_by_active_middleware(): void
    {
        $user = User::factory()->recordkeeper()->inactive()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_only_admin_can_access_user_management_and_toggle_account_status(): void
    {
        $admin = User::factory()->admin()->create();
        $recordkeeper = User::factory()->recordkeeper()->create();

        $this->actingAs($recordkeeper)
            ->get(route('users.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->patch(route('users.toggle-status', $recordkeeper))
            ->assertRedirect(route('users.index'));

        $this->assertFalse($recordkeeper->fresh()->is_active);
    }

    public function test_user_can_update_profile_and_password(): void
    {
        $user = User::factory()->recordkeeper()->create([
            'password' => Hash::make('OldPassword123'),
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Updated Recordkeeper Name',
                'email' => $user->email,
                'phone' => '09175551234',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertSame('Updated Recordkeeper Name', $user->fresh()->name);

        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'OldPassword123',
                'password' => 'NewPassword456',
                'password_confirmation' => 'NewPassword456',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertTrue(Hash::check('NewPassword456', $user->fresh()->password));
    }

    public function test_password_reset_request_endpoint_works(): void
    {
        $user = User::factory()->create();

        $this->get(route('password.request'))->assertOk();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');
    }
}
