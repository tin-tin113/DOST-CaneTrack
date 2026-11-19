<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleSwitchingTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_switch_between_english_and_hiligaynon_and_preference_persists(): void
    {
        $admin = User::factory()->admin()->create(['preferred_locale' => 'en']);

        $this->actingAs($admin)
            ->from(route('dashboard'))
            ->post(route('locale.update'), ['locale' => 'hil'])
            ->assertRedirect(route('dashboard'));

        $this->assertSame('hil', $admin->fresh()->preferred_locale);

        // Dashboard & Cultivation Activities render Hiligaynon labels
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mga Mangunguma')
            ->assertSee('Dashboard sang Produksyon');

        $this->actingAs($admin)
            ->get(route('cultivation-activities.create'))
            ->assertOk()
            ->assertSee('Pagpanghilamon (Weeding)');

        // Switch back to English
        $this->actingAs($admin)
            ->from(route('dashboard'))
            ->post(route('locale.update'), ['locale' => 'en'])
            ->assertRedirect(route('dashboard'));

        $this->assertSame('en', $admin->fresh()->preferred_locale);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Production Dashboard');
    }

    public function test_guest_can_switch_login_page_to_hiligaynon(): void
    {
        $this->from(route('login'))
            ->post(route('locale.update'), ['locale' => 'hil'])
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Mag-sulod sa imo account');
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('locale.update'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
    }
}
