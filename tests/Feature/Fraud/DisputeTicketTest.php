<?php

namespace Tests\Feature\Fraud;

use App\Models\CostEstimate;
use App\Models\DamageReport;
use App\Models\DisputeTicket;
use App\Models\FacilityCategory;
use App\Models\Region;
use App\Models\RepairProject;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DisputeTicketTest extends TestCase
{
    use DatabaseTransactions;

    private function createTicket(array $overrides = []): DisputeTicket
    {
        $reporter = User::factory()->create(['role_enum' => 'pelapor_guru', 'is_verified' => true]);

        $ticket = new DisputeTicket(array_merge([
            'ticket_code' => 'FRD-TEST-'.random_int(1000, 9999),
            'reference_type' => 'manual',
            'reference_id' => null,
            'reporter_id' => $reporter->id,
            'reporter_label' => $reporter->name,
            'target_school_name' => 'SDN Uji Integritas 3T',
            'target_region_name' => 'Kab. Sambas, Kalbar',
            'target_vendor_name' => 'CV Konstruksi Uji',
            'project_value' => 500_000_000,
            'potential_loss_amount' => 150_000_000,
            'risk_level' => DisputeTicket::RISK_KRITIS,
            'anomaly_score' => 92,
            'risk_note' => 'Score Anomali: 92/100',
            'violation_types' => ['deviasi_sni', 'markup_rab'],
            'indication_title' => 'Deviasi Material Atap SNI Uji',
            'claim_detail' => 'Terjadi penurunan spesifikasi atap spandek dari 0.35mm menjadi 0.18mm pada ruang kelas.',
            'status' => DisputeTicket::STATUS_OPEN,
            'handling_stage' => 'Audit Forensik Lapangan',
        ], $overrides));

        $ticket->appendAuditEntry($reporter->name, 'TIKET_DITERBITKAN', 'Tiket uji dibuat.');
        $ticket->save();

        return $ticket;
    }

    public function test_guest_is_redirected_from_fraud_routes(): void
    {
        $this->get(route('fraud.index'))->assertRedirect(route('login'));
        $this->get(route('fraud.create'))->assertRedirect(route('login'));
    }

    public function test_non_auditor_cannot_open_investigation_console_or_execute_protocols(): void
    {
        $guru = User::factory()->create(['role_enum' => 'pelapor_guru', 'is_verified' => true]);
        $ticket = $this->createTicket();

        $this->actingAs($guru)->get(route('fraud.index'))->assertForbidden();
        $this->actingAs($guru)->post(route('fraud.protocol', $ticket), [
            'action_type' => 'freeze_escrow',
        ])->assertForbidden();
    }

    public function test_verified_user_can_submit_fraud_report_with_digital_evidence(): void
    {
        Storage::fake('public');
        $guru = User::factory()->create(['role_enum' => 'pelapor_guru', 'is_verified' => true]);

        $response = $this->actingAs($guru)->post(route('fraud.store'), [
            'risk_level' => 'kritis',
            'target_school_name' => 'SDN 14 Mahakam Ulu',
            'target_region_name' => 'Kab. Mahakam Ulu, Kalimantan Timur',
            'target_vendor_name' => 'CV Mahakam Karya Perkasa',
            'project_value' => 420_000_000,
            'potential_loss_amount' => 168_000_000,
            'violation_types' => ['deviasi_sni', 'markup_rab'],
            'indication_title' => 'Deviasi Seng SNI & Mark-Up Volume Sloof',
            'claim_detail' => 'Berdasarkan inspeksi lapangan, atap spandek 0.35mm diganti seng 0.18mm dan besi sloof 8mm.',
            'evidence_files' => [
                UploadedFile::fake()->create('foto-atap.jpg', 100, 'image/jpeg'),
                UploadedFile::fake()->create('uji-spektro.pdf', 120, 'application/pdf'),
            ],
            'freeze_escrow' => '1',
            'issue_sp1' => '1',
            'integrity_confirmed' => '1',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('status');

        $created = DisputeTicket::query()->where('indication_title', 'Deviasi Seng SNI & Mark-Up Volume Sloof')->first();
        $this->assertNotNull($created);
        $this->assertTrue($created->escrow_frozen);
        $this->assertTrue($created->sp1_issued);
        $this->assertSame(DisputeTicket::STATUS_UNDER_INVESTIGATION, $created->status);
        $this->assertCount(2, $created->evidence_files);
        $this->assertNotEmpty($created->integrity_hash);
        $this->assertNotEmpty($created->audit_trail);
    }

    public function test_fraud_report_requires_integrity_oath_and_minimum_detail(): void
    {
        $auditor = User::factory()->create(['role_enum' => 'auditor_relawan', 'is_verified' => true]);

        $response = $this->actingAs($auditor)->post(route('fraud.store'), [
            'risk_level' => 'tinggi',
            'violation_types' => [],
            'claim_detail' => 'Terlalu singkat',
        ]);

        $response->assertSessionHasErrors(['violation_types', 'claim_detail', 'integrity_confirmed']);
    }

    public function test_auditor_and_admin_can_view_filter_update_and_execute_protocols(): void
    {
        $auditor = User::factory()->create(['role_enum' => 'auditor_relawan', 'is_verified' => true]);
        $admin = User::factory()->create(['role_enum' => 'admin_dinas', 'is_verified' => true]);
        $ticket = $this->createTicket(['risk_level' => DisputeTicket::RISK_KRITIS]);

        // Auditor opens console & filters
        $this->actingAs($auditor)
            ->get(route('fraud.index', ['risk' => 'kritis']))
            ->assertOk()
            ->assertSee($ticket->ticket_code);

        // Admin views Fraud tab inside admin.users.index
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['tab' => 'fraud']))
            ->assertOk()
            ->assertSee($ticket->ticket_code);

        // Execute rapid protocol: freeze_escrow -> escalate_irjen
        $this->actingAs($auditor)
            ->post(route('fraud.protocol', $ticket), ['action_type' => 'freeze_escrow'])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertTrue($ticket->escrow_frozen);
        $this->assertSame(DisputeTicket::STATUS_UNDER_INVESTIGATION, $ticket->status);

        // Update investigation status & verdict
        $this->actingAs($auditor)
            ->patch(route('fraud.update', $ticket), [
                'status' => DisputeTicket::STATUS_RESOLVED,
                'investigator_id' => $auditor->id,
                'handling_stage' => 'Sanksi & Pengembalian Dana',
                'verdict' => 'Vendor wajib mengganti material sesuai SNI dalam 14 hari.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(DisputeTicket::STATUS_RESOLVED, $ticket->status);
        $this->assertSame($auditor->id, $ticket->investigator_id);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertGreaterThanOrEqual(3, count($ticket->audit_trail));
    }

    public function test_auditor_can_close_and_archive_ticket_via_destroy(): void
    {
        $auditor = User::factory()->create(['role_enum' => 'auditor_relawan', 'is_verified' => true]);
        $ticket = $this->createTicket();

        $this->actingAs($auditor)
            ->delete(route('fraud.destroy', $ticket), ['verdict' => 'Klarifikasi diterima, tidak terbukti fraud.'])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(DisputeTicket::STATUS_DISMISSED, $ticket->status);
        $this->assertFalse($ticket->escrow_frozen);
        $this->assertNotNull($ticket->resolved_at);
    }

    public function test_fraud_detail_page_displays_evidence_files_protocols_and_audit_trail(): void
    {
        Storage::fake('public');
        $auditor = User::factory()->create(['role_enum' => 'auditor_relawan', 'is_verified' => true]);

        $this->actingAs($auditor)->post(route('fraud.store'), [
            'risk_level' => 'kritis',
            'target_school_name' => 'SDN Detail Bukti 3T',
            'target_region_name' => 'Kab. Sambas',
            'target_vendor_name' => 'CV Bukti Uji',
            'violation_types' => ['deviasi_sni'],
            'indication_title' => 'Detail Bukti Forensik PBI-15',
            'claim_detail' => 'Pengujian tampilan halaman detail bukti fisik dan jejak audit SHA-256.',
            'evidence_files' => [UploadedFile::fake()->create('lampiran-forensik.pdf', 120, 'application/pdf')],
            'freeze_escrow' => '1',
            'issue_sp1' => '1',
            'integrity_confirmed' => '1',
        ])->assertRedirect(route('fraud.index'));

        $ticket = DisputeTicket::query()->where('indication_title', 'Detail Bukti Forensik PBI-15')->firstOrFail();

        $this->actingAs($auditor)
            ->get(route('fraud.show', $ticket))
            ->assertOk()
            ->assertSee('lampiran-forensik.pdf')
            ->assertSee('ESCROW DIBEKUKAN')
            ->assertSee('SP-1 DITERBITKAN')
            ->assertSee('Jejak Audit Kronologis');
    }

    public function test_fraud_create_back_link_adapts_label_for_non_auditor(): void
    {
        $guru = User::factory()->create(['role_enum' => 'pelapor_guru', 'is_verified' => true]);
        $auditor = User::factory()->create(['role_enum' => 'auditor_relawan', 'is_verified' => true]);

        $this->actingAs($guru)
            ->get(route('fraud.create'))
            ->assertOk()
            ->assertSee('Kembali ke Dashboard');

        $this->actingAs($auditor)
            ->get(route('fraud.create'))
            ->assertOk()
            ->assertSee('Kembali ke Konsol Investigasi Fraud');
    }

    public function test_disbursement_is_blocked_while_project_escrow_is_frozen_and_allowed_after_unfreeze(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role_enum' => 'admin_dinas', 'is_verified' => true]);
        $region = Region::query()->first() ?? Region::query()->create([
            'code' => '9997',
            'name' => 'Kab. Uji Guard Escrow',
            'level' => 'kab',
            'is_3t' => true,
            'is_tertinggal' => true,
            'is_terdepan' => false,
            'is_terluar' => false,
        ]);
        $school = School::query()->first() ?? School::query()->create([
            'region_id' => $region->id,
            'npsn' => '97'.random_int(100000, 999999),
            'name' => 'SDN Uji Escrow Block',
            'educational_level' => 'SD',
            'address' => 'Jl. Uji 3T',
            'is_active' => true,
        ]);
        $category = FacilityCategory::query()->first() ?? FacilityCategory::query()->create([
            'name' => 'Sanitasi',
            'sub_category' => 'Air Bersih',
            'urgency_weight' => 4,
            'default_unit' => 'Unit',
            'is_enabled' => true,
        ]);
        $report = DamageReport::query()->create([
            'ticket_num' => 'TKT-FRZ-'.random_int(10000, 99999),
            'school_id' => $school->id,
            'reporter_id' => $admin->id,
            'category_id' => $category->id,
            'title' => 'Laporan Uji Pembekuan Escrow',
            'description' => 'Memastikan pencairan diblokir ketika escrow dibekukan.',
            'severity_level' => 4,
            'status' => 'in_repair',
        ]);
        $project = RepairProject::query()->create([
            'project_code' => 'PRI-FRZ-'.random_int(10000, 99999),
            'school_id' => $school->id,
            'report_id' => $report->id,
            'title' => 'Proyek Uji Escrow Guard',
            'contractor_name' => 'CV Guard Escrow',
            'budget_allocated' => 100_000_000,
            'budget_spent' => 0,
            'target_start' => now()->toDateString(),
            'target_end' => now()->addDays(60)->toDateString(),
            'progress_pct' => 25,
            'status' => 'in_progress',
        ]);
        CostEstimate::query()->create([
            'project_id' => $project->id,
            'item_name' => 'Pekerjaan Atap Uji Guard',
            'quantity' => 1,
            'unit_price' => 100_000_000,
            'total_price' => 100_000_000,
            'approval_status' => 'Approved',
        ]);

        $ticket = $this->createTicket([
            'project_id' => $project->id,
            'school_id' => $school->id,
            'escrow_frozen' => true,
            'status' => DisputeTicket::STATUS_UNDER_INVESTIGATION,
        ]);

        // Ketika escrow dibekukan, pencairan harus tertolak oleh validasi
        $this->actingAs($admin)
            ->post(route('pendanaan.pencairan.store'), [
                'project_id' => $project->id,
                'stage_num' => 1,
                'receipt_file' => UploadedFile::fake()->create('kuitansi_blocked.pdf', 120, 'application/pdf'),
                'otp_code' => '849201',
            ])
            ->assertSessionHasErrors(['project_id']);

        // Setelah pembekuan dicabut, pencairan dapat diproses kembali
        $this->actingAs($admin)
            ->post(route('fraud.protocol', $ticket), ['action_type' => 'unfreeze_escrow'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('pendanaan.pencairan.store'), [
                'project_id' => $project->id,
                'stage_num' => 1,
                'receipt_file' => UploadedFile::fake()->create('kuitansi_unfrozen.pdf', 120, 'application/pdf'),
                'otp_code' => '849201',
            ])
            ->assertRedirect(route('pendanaan.pencairan'))
            ->assertSessionHas('success');
    }
}
