<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Pengujian MED-01 (SCRUM-43): memastikan akun demo pending@eduinfra.test
 * selalu berada pada status is_verified = false agar alur approval /admin/registrations dapat diuji.
 */
class PendingDemoUserTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_seeder_resets_pending_demo_account_to_unverified_state(): void
    {
        $this->seed(UserSeeder::class);

        $pending = User::query()->where('email', 'pending@eduinfra.test')->firstOrFail();

        // Simulasikan akun sebelumnya pernah disetujui atau ditolak
        $pending->forceFill([
            'is_verified' => true,
            'approved_at' => now(),
            'rejected_at' => now(),
            'rejection_reason' => 'Pengujian sebelumnya',
        ])->save();

        // Jalankan ulang UserSeeder: harus kembali ke status pending bersih
        $this->seed(UserSeeder::class);

        $pending->refresh();

        $this->assertFalse((bool) $pending->is_verified);
        $this->assertNull($pending->approved_at);
        $this->assertNull($pending->rejected_at);
        $this->assertNull($pending->rejection_reason);
        $this->assertNull($pending->reviewed_by);
        $this->assertNotNull($pending->registration_role);
    }

    public function test_pending_demo_account_appears_in_admin_registrations_queue(): void
    {
        $this->seed(UserSeeder::class);

        $admin = User::query()->where('role_enum', UserRole::AdminDinas->value)->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.registrations.index'));

        $response->assertOk();
        $response->assertSee('pending@eduinfra.test');
    }
}
