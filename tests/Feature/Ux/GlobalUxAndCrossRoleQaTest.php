<?php

namespace Tests\Feature\Ux;

use App\Enums\UserRole;
use App\Models\DisputeTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GlobalUxAndCrossRoleQaTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $role, bool $verified = true): User
    {
        return User::factory()->create([
            'role_enum' => $role,
            'is_verified' => $verified,
        ]);
    }

    public function test_guests_are_redirected_to_login_from_ux_routes(): void
    {
        $this->get(route('omni-search'))->assertRedirect(route('login'));
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->post(route('notifications.read'))->assertRedirect(route('login'));
        $this->get(route('ux.info', ['topic' => 'panduan-pengguna']))->assertRedirect(route('login'));
    }

    public function test_omni_search_respects_role_boundaries_and_validates_query(): void
    {
        $guru = $this->makeUser(UserRole::PelaporGuru->value);
        $csr = $this->makeUser(UserRole::MitraCsr->value);
        $auditor = $this->makeUser(UserRole::AuditorRelawan->value);

        $uniqueSchool = 'SDN Uji Omni QA ' . random_int(10000, 99999);
        $ticket = new DisputeTicket([
            'ticket_code' => 'FRD-QA-' . random_int(1000, 9999),
            'reference_type' => 'manual',
            'reference_id' => null,
            'reporter_id' => $guru->id,
            'reporter_label' => $guru->name,
            'target_school_name' => $uniqueSchool,
            'target_region_name' => 'Kab. Sambas',
            'target_vendor_name' => 'CV QA Tester',
            'project_value' => 100_000_000,
            'potential_loss_amount' => 25_000_000,
            'risk_level' => DisputeTicket::RISK_TINGGI,
            'anomaly_score' => 75,
            'risk_note' => 'Score Anomali: 75/100',
            'violation_types' => ['markup_rab'],
            'indication_title' => 'Indikasi Uji Omni QA',
            'claim_detail' => 'Pengujian batas visibilitas omni search antar peran.',
            'status' => DisputeTicket::STATUS_OPEN,
            'handling_stage' => 'Audit Forensik Lapangan',
        ]);
        $ticket->appendAuditEntry($guru->name, 'TIKET_DITERBITKAN', 'Tiket QA dibuat.');
        $ticket->save();

        // Auditor/Admin dapat melihat hasil tiket investigasi fraud di Omni Search
        $auditorRes = $this->actingAs($auditor)
            ->getJson(route('omni-search', ['q' => $uniqueSchool]))
            ->assertOk();

        $auditorGroupKeys = collect($auditorRes->json('groups'))->pluck('key')->all();
        $this->assertContains('fraud', $auditorGroupKeys);

        // Pelapor Guru dan Mitra CSR tidak boleh mendapat bocoran tiket fraud internal di Omni Search
        foreach ([$guru, $csr] as $nonAuditor) {
            $res = $this->actingAs($nonAuditor)
                ->getJson(route('omni-search', ['q' => $uniqueSchool]))
                ->assertOk();

            $groupKeys = collect($res->json('groups'))->pluck('key')->all();
            $this->assertNotContains('fraud', $groupKeys);
        }

        // Pencarian halaman HTML biasa (Enter pada navbar) juga bekerja
        $this->actingAs($guru)
            ->get(route('omni-search', ['q' => 'Matching']))
            ->assertOk()
            ->assertSee('OMNI SEARCH TERPADU');

        // Validasi FormRequest batas panjang karakter
        $this->actingAs($guru)
            ->getJson(route('omni-search', ['q' => str_repeat('a', 105)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['q']);
    }

    public function test_notification_bell_is_role_aware_and_can_mark_all_read(): void
    {
        // Buat satu akun pending agar Admin Dinas pasti punya notifikasi
        $this->makeUser(UserRole::PelaporGuru->value, false);

        foreach ([
            UserRole::AdminDinas->value,
            UserRole::AuditorRelawan->value,
            UserRole::MitraCsr->value,
            UserRole::PelaporGuru->value,
        ] as $role) {
            $user = $this->makeUser($role, true);

            $feed = $this->actingAs($user)
                ->getJson(route('notifications.index'))
                ->assertOk()
                ->assertJsonStructure(['unread_count', 'is_marked_read', 'role_label', 'items']);

            $this->assertNotEmpty($feed->json('role_label'));

            $this->actingAs($user)
                ->postJson(route('notifications.read'))
                ->assertOk()
                ->assertJson(['unread_count' => 0, 'is_marked_read' => true]);

            $this->actingAs($user)
                ->getJson(route('notifications.index'))
                ->assertOk()
                ->assertJson(['unread_count' => 0, 'is_marked_read' => true]);
        }
    }

    public function test_footer_links_and_info_center_topics_render_cleanly_across_roles(): void
    {
        $topics = [
            'standar-sarpras',
            'pedoman-csr',
            'sop-verifikasi',
            'kebijakan-privasi',
            'helpdesk',
            'layanan-auditor',
            'panduan-pengguna',
        ];

        $guru = $this->makeUser(UserRole::PelaporGuru->value);
        $admin = $this->makeUser(UserRole::AdminDinas->value);

        // Pastikan footer tidak lagi memakai anchor mati #audit / #csr / #standar-sarpras
        $guruDashboard = $this->actingAs($guru)->get(route('dashboard'))->assertOk();
        $guruDashboard->assertDontSee('href="#audit"', false);
        $guruDashboard->assertDontSee('href="#csr"', false);
        $guruDashboard->assertDontSee('href="#standar-sarpras"', false);
        $guruDashboard->assertDontSee(route('admin.schools.index'), false);
        $guruDashboard->assertSee(route('ux.info', ['topic' => 'panduan-pengguna']), false);

        $adminDashboard = $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $adminDashboard->assertSee(route('admin.schools.index'), false);

        foreach ($topics as $topic) {
            $this->actingAs($guru)
                ->get(route('ux.info', ['topic' => $topic]))
                ->assertOk();
        }
    }

    public function test_cross_role_rbac_access_matrix_across_all_domains(): void
    {
        $guru = $this->makeUser(UserRole::PelaporGuru->value, true);
        $auditor = $this->makeUser(UserRole::AuditorRelawan->value, true);
        $csr = $this->makeUser(UserRole::MitraCsr->value, true);
        $admin = $this->makeUser(UserRole::AdminDinas->value, true);
        $unverified = $this->makeUser(UserRole::AdminDinas->value, false);

        $adminOnlyRoutes = [
            'admin.schools.index',
            'admin.regions.index',
            'admin.categories.index',
            'admin.users.index',
            'admin.registrations.index',
        ];

        // 1. Pelapor Guru: akses modul pelaporan & umum, ditolak dari konsol fraud & admin
        foreach (['dashboard', 'reports.index', 'reports.create', 'fraud.create'] as $routeName) {
            $this->actingAs($guru)->get(route($routeName))->assertOk();
        }
        $this->actingAs($guru)->get(route('fraud.index'))->assertForbidden();
        foreach ($adminOnlyRoutes as $routeName) {
            $this->actingAs($guru)->get(route($routeName))->assertForbidden();
        }

        // 2. Auditor / Relawan: akses audit, renovasi (RAB/milestone/vendor) & konsol fraud, ditolak dari admin master
        foreach (['reports.index', 'renovasi.index', 'renovasi.rab', 'renovasi.milestones', 'renovasi.vendors', 'fraud.index', 'fraud.create'] as $routeName) {
            $this->actingAs($auditor)->get(route($routeName))->assertOk();
        }
        foreach ($adminOnlyRoutes as $routeName) {
            $this->actingAs($auditor)->get(route($routeName))->assertForbidden();
        }

        // 3. Mitra CSR: akses penuh pendanaan, wall of donors & pencairan, ditolak dari konsol fraud & admin
        foreach (['pendanaan.index', 'pendanaan.wall-of-donors', 'pendanaan.pencairan', 'fraud.create'] as $routeName) {
            $this->actingAs($csr)->get(route($routeName))->assertOk();
        }
        $this->actingAs($csr)->get(route('fraud.index'))->assertForbidden();
        foreach ($adminOnlyRoutes as $routeName) {
            $this->actingAs($csr)->get(route($routeName))->assertForbidden();
        }

        // 4. Admin Dinas: akses penuh seluruh modul master data & konsol fraud
        foreach (array_merge(['dashboard', 'fraud.index'], $adminOnlyRoutes) as $routeName) {
            $this->actingAs($admin)->get(route($routeName))->assertOk();
        }

        // 5. Akun Belum Terverifikasi tetap ditolak pada rute otoritas
        $this->actingAs($unverified)->get(route('fraud.index'))->assertForbidden();
        foreach ($adminOnlyRoutes as $routeName) {
            $this->actingAs($unverified)->get(route($routeName))->assertForbidden();
        }
    }
}
