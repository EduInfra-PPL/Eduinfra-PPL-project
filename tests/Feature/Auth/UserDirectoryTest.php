<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UserDirectoryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_non_admin_cannot_open_page(): void
    {
        $user = User::factory()->create(['role_enum' => 'pelapor_guru', 'is_verified' => true]);

        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_admin_sees_users(): void
    {
        $admin = User::factory()->create(['role_enum' => 'admin_dinas', 'is_verified' => true]);
        $other = User::factory()->create(['is_verified' => true]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($other->email)
            ->assertSee('Matriks RBAC');
    }

    public function test_login_event_records_activity(): void
    {
        $user = User::factory()->create(['is_verified' => true]);

        event(new Login('web', $user, false));
        event(new Login('web', $user, false));

        $user->refresh();
        $this->assertSame(2, (int) $user->login_count);
        $this->assertNotNull($user->last_login_at);
    }

    public function test_admin_can_update_user_rbac_role(): void
    {
        $admin = User::factory()->create(['role_enum' => 'admin_dinas', 'is_verified' => true]);
        $targetUser = User::factory()->create(['role_enum' => 'pelapor_guru', 'is_verified' => true]);

        $response = $this->actingAs($admin)
            ->patch(route('admin.users.update-role', $targetUser), [
                'role_enum' => 'auditor_relawan',
            ]);

        $response->assertRedirect();
        $targetUser->refresh();
        $this->assertSame('auditor_relawan', $targetUser->role_enum);
    }

    public function test_admin_can_export_security_audit_log_csv(): void
    {
        $admin = User::factory()->create(['role_enum' => 'admin_dinas', 'is_verified' => true]);

        $response = $this->actingAs($admin)
            ->get(route('admin.users.export'));

        $response->assertOk();
        $this->assertTrue(str_contains((string) $response->headers->get('content-type'), 'text/csv'));
    }

    public function test_admin_can_create_custom_role(): void
    {
        $admin = User::factory()->create(['role_enum' => 'admin_dinas', 'is_verified' => true]);

        $response = $this->actingAs($admin)
            ->post(route('admin.users.custom-roles.store'), [
                'name' => 'Auditor Khusus Satgassus Tipikor Daerah 3T',
                'code' => 'stp',
                'institution' => 'KPK / Satgas Investigasi Tipikor Irjen',
                'access_level' => 'Level 3 - Audit Forensik & Verifikasi Spasial (Ad-Hoc)',
                'description' => 'Mandat khusus investigasi',
                'permissions' => [
                    'domain1' => ['read' => '1', 'verify' => '1'],
                ],
            ]);

        $response->assertRedirect(route('admin.users.index', ['tab' => 'rbac']));
        $response->assertSessionHas('status');
    }

    public function test_admin_can_view_sessions_tab_and_update_session_policy(): void
    {
        $admin = User::factory()->create(['role_enum' => 'admin_dinas', 'is_verified' => true]);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['tab' => 'sessions']))
            ->assertOk()
            ->assertSee('Audit Trail')
            ->assertSee('Log Audit Forensik');

        $response = $this->actingAs($admin)
            ->post(route('admin.users.session-policy'), [
                'token_ttl_hours' => 6,
                'rate_limit_max' => 4,
                'require_2fa' => '1',
            ]);

        $response->assertRedirect(route('admin.users.index', ['tab' => 'sessions']));
        $response->assertSessionHas('status');
    }
}
