<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_guest_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_demo_seeder_populates_valid_data_and_all_main_pages_render(): void
    {
        $this->seed(DemoDataSeeder::class);

        $admin = User::query()->where('email', 'admin@canetrack.local')->firstOrFail();
        $maria = User::query()->where('email', 'maria.recordkeeper@canetrack.local')->firstOrFail();

        foreach ([
            route('dashboard'),
            route('farmers.index'),
            route('farms.index'),
            route('cropping-cycles.index'),
            route('cultivation-activities.index'),
            route('agricultural-inputs.index'),
            route('production-expenses.index'),
            route('harvest-records.index'),
            route('reports.index'),
            route('users.index'),
            route('profile.edit'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        // Verify recordkeeper dashboard and modules render cleanly (and User Management is 403)
        $this->actingAs($maria)->get(route('dashboard'))->assertOk();
        $this->actingAs($maria)->get(route('harvest-records.index'))->assertOk();
        $this->actingAs($maria)->get(route('users.index'))->assertForbidden();
    }
}
