<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Farmer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_model_create_update_and_delete_events_are_recorded(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $farmer = Farmer::factory()->create([
            'farmer_code' => 'FMR-9001',
            'full_name' => 'Roberto Santos',
            'status' => Farmer::STATUS_ACTIVE,
        ]);

        $createdLog = AuditLog::query()
            ->where('event', AuditLog::EVENT_CREATED)
            ->where('auditable_type', Farmer::class)
            ->where('auditable_id', $farmer->id)
            ->first();

        $this->assertNotNull($createdLog);
        $this->assertSame($admin->id, $createdLog->user_id);
        $this->assertSame('FMR-9001 — Roberto Santos', $createdLog->auditable_label);
        $this->assertSame('Roberto Santos', $createdLog->new_values['full_name']);
        $this->assertNull($createdLog->old_values);

        $farmer->update(['full_name' => 'Roberto M. Santos']);

        $updatedLog = AuditLog::query()
            ->where('event', AuditLog::EVENT_UPDATED)
            ->where('auditable_type', Farmer::class)
            ->where('auditable_id', $farmer->id)
            ->first();

        $this->assertNotNull($updatedLog);
        $this->assertSame(['full_name' => 'Roberto Santos'], $updatedLog->old_values);
        $this->assertSame(['full_name' => 'Roberto M. Santos'], $updatedLog->new_values);

        $farmer->delete();

        $deletedLog = AuditLog::query()
            ->where('event', AuditLog::EVENT_DELETED)
            ->where('auditable_type', Farmer::class)
            ->where('auditable_id', $farmer->id)
            ->first();

        $this->assertNotNull($deletedLog);
        $this->assertSame('Roberto M. Santos', $deletedLog->old_values['full_name']);
        $this->assertNull($deletedLog->new_values);
    }

    public function test_sensitive_user_attributes_are_excluded_from_audit_logs(): void
    {
        $user = User::factory()->create([
            'email' => 'sensitive@canetrack.test',
        ]);

        $log = AuditLog::query()
            ->where('event', AuditLog::EVENT_CREATED)
            ->where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->first();

        $this->assertNotNull($log);
        $this->assertArrayNotHasKey('password', $log->new_values ?? []);
        $this->assertArrayNotHasKey('remember_token', $log->new_values ?? []);
    }

    public function test_authentication_events_are_logged(): void
    {
        $user = User::factory()->admin()->create([
            'email' => 'audit-admin@canetrack.test',
            'password' => 'SecretPass123!',
        ]);

        $this->post(route('login.store'), [
            'email' => 'audit-admin@canetrack.test',
            'password' => 'WrongPassword!',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseHas('audit_logs', [
            'event' => AuditLog::EVENT_LOGIN_FAILED,
            'auditable_label' => 'audit-admin@canetrack.test',
        ]);

        $this->post(route('login.store'), [
            'email' => 'audit-admin@canetrack.test',
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('audit_logs', [
            'event' => AuditLog::EVENT_LOGIN,
            'user_id' => $user->id,
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
        ]);

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertDatabaseHas('audit_logs', [
            'event' => AuditLog::EVENT_LOGOUT,
            'user_id' => $user->id,
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
        ]);
    }

    public function test_only_administrators_can_access_audit_logs(): void
    {
        $admin = User::factory()->admin()->create();
        $recordkeeper = User::factory()->recordkeeper()->create();
        $log = AuditLog::query()->firstOrFail();

        $this->get(route('audit-logs.index'))->assertRedirect(route('login'));

        $this->actingAs($recordkeeper)
            ->get(route('audit-logs.index'))
            ->assertForbidden();

        $this->actingAs($recordkeeper)
            ->get(route('audit-logs.show', $log))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('Audit Logs');

        $this->actingAs($admin)
            ->get(route('audit-logs.show', $log))
            ->assertOk()
            ->assertSee('Event Metadata');
    }

    public function test_admin_can_filter_audit_logs_by_event_and_module(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Farmer::factory()->create(['full_name' => 'Filtered Farmer']);

        $this->get(route('audit-logs.index', [
            'event' => AuditLog::EVENT_CREATED,
            'module' => Farmer::class,
            'search' => 'Filtered Farmer',
        ]))
            ->assertOk()
            ->assertSee('Filtered Farmer');
    }
}
