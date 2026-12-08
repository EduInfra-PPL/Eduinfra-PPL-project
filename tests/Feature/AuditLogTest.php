<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\CostEstimate;
use App\Models\DamageReport;
use App\Models\FacilityCategory;
use App\Models\RepairProject;
use App\Models\ReportMedia;
use App\Models\School;
use App\Models\User;
use App\Services\Pendanaan\VerifiedProjectLookupService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Memastikan tabel audit_logs memiliki seluruh kolom yang disyaratkan PBI-06 (SCRUM-32).
     */
    public function test_audit_logs_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('audit_logs'));

        $expectedColumns = [
            'id',
            'report_id',
            'auditor_id',
            'inspection_date',
            'physical_score',
            'audit_status',
            'notes',
            'created_at',
            'updated_at',
        ];

        foreach ($expectedColumns as $column) {
            $this->assertTrue(
                Schema::hasColumn('audit_logs', $column),
                "Column [{$column}] does not exist on [audit_logs] table."
            );
        }
    }

    /**
     * Memastikan relasi Eloquent timbal balik antara AuditLog, DamageReport, dan User berfungsi.
     */
    public function test_audit_log_and_damage_report_user_relationships(): void
    {
        $school = School::active()->first();
        $category = FacilityCategory::where('is_enabled', true)->first();
        $auditor = User::factory()->create();

        $report = DamageReport::create([
            'ticket_num' => 'RPT-TEST-AUDIT-01',
            'school_id' => $school->id,
            'category_id' => $category->id,
            'reporter_id' => $auditor->id,
            'title' => 'Pengujian Relasi AuditLog PBI-06',
            'description' => 'Deskripsi pengujian relasi antara DamageReport, AuditLog, dan User.',
            'severity_level' => 4,
            'status' => 'pending',
        ]);

        $auditLog = AuditLog::create([
            'report_id' => $report->id,
            'auditor_id' => $auditor->id,
            'inspection_date' => '2026-11-27',
            'physical_score' => 4.25,
            'audit_status' => AuditLog::STATUS_APPROVED,
            'notes' => 'Hasil inspeksi lapangan menunjukkan kerusakan atap sesuai laporan.',
        ]);

        $this->assertInstanceOf(DamageReport::class, $auditLog->damageReport);
        $this->assertEquals($report->id, $auditLog->damageReport->id);

        $this->assertInstanceOf(User::class, $auditLog->auditor);
        $this->assertEquals($auditor->id, $auditLog->auditor->id);

        $this->assertTrue($report->auditLogs->contains('id', $auditLog->id));
        $this->assertTrue($auditor->auditLogs->contains('id', $auditLog->id));
    }

    /**
     * Memastikan query scopes dan accessors label/badge pada model AuditLog akurat.
     */
    public function test_audit_log_scopes_and_accessors(): void
    {
        $school = School::active()->first();
        $category = FacilityCategory::where('is_enabled', true)->first();
        $auditor = User::factory()->create();

        $report = DamageReport::create([
            'ticket_num' => 'RPT-TEST-AUDIT-02',
            'school_id' => $school->id,
            'category_id' => $category->id,
            'reporter_id' => $auditor->id,
            'title' => 'Pengujian Scopes dan Accessor AuditLog',
            'description' => 'Deskripsi pengujian scopes status dan accessor label pada AuditLog.',
            'severity_level' => 3,
            'status' => 'pending',
        ]);

        $approved = AuditLog::create([
            'report_id' => $report->id,
            'auditor_id' => $auditor->id,
            'inspection_date' => '2026-11-27',
            'physical_score' => 4.50,
            'audit_status' => AuditLog::STATUS_APPROVED,
            'notes' => 'Disetujui untuk tahap renovasi.',
        ]);

        $needsReview = AuditLog::create([
            'report_id' => $report->id,
            'auditor_id' => $auditor->id,
            'inspection_date' => '2026-11-27',
            'physical_score' => 3.00,
            'audit_status' => AuditLog::STATUS_NEEDS_REVIEW,
            'notes' => 'Membutuhkan dokumen foto tambahan.',
        ]);

        $rejected = AuditLog::create([
            'report_id' => $report->id,
            'auditor_id' => $auditor->id,
            'inspection_date' => '2026-11-27',
            'physical_score' => 1.25,
            'audit_status' => AuditLog::STATUS_REJECTED,
            'notes' => 'Laporan tidak sesuai kondisi lapangan.',
        ]);

        $this->assertTrue(AuditLog::approved()->where('id', $approved->id)->exists());
        $this->assertTrue(AuditLog::needsReview()->where('id', $needsReview->id)->exists());
        $this->assertTrue(AuditLog::rejected()->where('id', $rejected->id)->exists());

        $this->assertEquals('Disetujui (Verified)', $approved->status_label);
        $this->assertStringContainsString('emerald', $approved->status_badge_class);

        $this->assertEquals('Perlu Tinjauan Ulang', $needsReview->status_label);
        $this->assertStringContainsString('amber', $needsReview->status_badge_class);

        $this->assertEquals('Ditolak', $rejected->status_label);
        $this->assertStringContainsString('rose', $rejected->status_badge_class);
    }

    /**
     * [Fase 3B] Pastikan endpoint audit_logs memblokir Pelapor, Mitra CSR, & akun belum terverifikasi (403).
     */
    public function test_audit_log_endpoints_enforce_rbac_for_pelapor_mitra_and_unverified_users(): void
    {
        $school = School::active()->first();
        $category = FacilityCategory::where('is_enabled', true)->first();

        $pelapor = User::factory()->create(['role_enum' => UserRole::PelaporGuru->value]);
        $mitra = User::factory()->create(['role_enum' => UserRole::MitraCsr->value]);
        $unverifiedAuditor = User::factory()->create([
            'role_enum' => UserRole::AuditorRelawan->value,
            'is_verified' => false,
        ]);
        $verifiedAuditor = User::factory()->create([
            'role_enum' => UserRole::AuditorRelawan->value,
            'is_verified' => true,
        ]);

        $report = DamageReport::create([
            'ticket_num' => 'RPT-3B-RBAC-' . Str::random(4),
            'school_id' => $school->id,
            'category_id' => $category->id,
            'reporter_id' => $pelapor->id,
            'title' => 'Pengujian RBAC Endpoint AuditLog',
            'description' => 'Memastikan endpoint audit hanya boleh diakses Auditor atau Admin Dinas.',
            'severity_level' => 4,
            'status' => 'pending',
        ]);

        $auditLog = AuditLog::create([
            'report_id' => $report->id,
            'auditor_id' => $verifiedAuditor->id,
            'inspection_date' => now()->toDateString(),
            'physical_score' => 3.50,
            'audit_status' => AuditLog::STATUS_NEEDS_REVIEW,
            'notes' => 'Log awal untuk pengujian proteksi update dan delete.',
        ]);

        $payload = [
            'inspection_date' => now()->toDateString(),
            'physical_score' => 4.25,
            'audit_status' => AuditLog::STATUS_APPROVED,
            'notes' => 'Percobaan verifikasi oleh akun yang tidak berwenang.',
        ];

        foreach ([$pelapor, $mitra, $unverifiedAuditor] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)
                ->postJson(route('reports.audit-logs.store', $report), $payload)
                ->assertForbidden();

            $this->actingAs($unauthorizedUser)
                ->patchJson(route('reports.audit-logs.update', $auditLog), $payload)
                ->assertForbidden();

            $this->actingAs($unauthorizedUser)
                ->deleteJson(route('reports.audit-logs.destroy', $auditLog))
                ->assertForbidden();
        }
    }

    /**
     * [Fase 3B] Uji alur lengkap CRUD endpoint AuditLog (JSON & HTML redirect) serta sinkronisasi status laporan.
     */
    public function test_auditor_and_admin_can_crud_audit_logs_and_sync_report_status(): void
    {
        $school = School::active()->first();
        $category = FacilityCategory::where('is_enabled', true)->first();

        $pelapor = User::factory()->create(['role_enum' => UserRole::PelaporGuru->value]);
        $auditor = User::factory()->create(['role_enum' => UserRole::AuditorRelawan->value]);
        $admin = User::factory()->create(['role_enum' => UserRole::AdminDinas->value]);

        $report = DamageReport::create([
            'ticket_num' => 'RPT-3B-CRUD-' . Str::random(4),
            'school_id' => $school->id,
            'category_id' => $category->id,
            'reporter_id' => $pelapor->id,
            'title' => 'Pengujian CRUD AuditLog Endpoint',
            'description' => 'Memastikan endpoint store, update, dan destroy menyinkronkan status laporan.',
            'severity_level' => 5,
            'status' => 'pending',
        ]);

        // 1. Auditor mencatat hasil inspeksi Approved -> status tiket menjadi verified
        $storeResponse = $this->actingAs($auditor)->postJson(
            route('reports.audit-logs.store', $report),
            [
                'inspection_date' => now()->toDateString(),
                'physical_score' => 4.50,
                'audit_status' => AuditLog::STATUS_APPROVED,
                'notes' => 'Kerusakan struktur atap terbukti sesuai laporan sekolah.',
            ]
        );

        $storeResponse->assertStatus(201)->assertJsonPath('success', true);
        $auditId = $storeResponse->json('data.id');
        $this->assertNotNull($auditId);
        $this->assertEquals('verified', $report->fresh()->status);

        // 2. Admin Dinas mengoreksi menjadi Rejected -> status tiket menjadi rejected
        $updateResponse = $this->actingAs($admin)->patchJson(
            route('reports.audit-logs.update', $auditId),
            [
                'inspection_date' => now()->toDateString(),
                'physical_score' => 1.50,
                'audit_status' => AuditLog::STATUS_REJECTED,
                'notes' => 'Setelah audit lanjutan ditemukan duplikasi pengajuan.',
            ]
        );

        $updateResponse->assertOk()->assertJsonPath('data.audit_status', AuditLog::STATUS_REJECTED);
        $this->assertEquals('rejected', $report->fresh()->status);

        // 3. Auditor menganulir log -> status tiket kembali ke pending
        $this->actingAs($auditor)
            ->deleteJson(route('reports.audit-logs.destroy', $auditId))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('audit_logs', ['id' => $auditId]);
        $this->assertEquals('pending', $report->fresh()->status);

        // 4. Uji alur HTML form redirect standar menuju reports.show
        $webStore = $this->actingAs($auditor)->post(
            route('reports.audit-logs.store', $report),
            [
                'inspection_date' => now()->toDateString(),
                'physical_score' => 4.00,
                'audit_status' => AuditLog::STATUS_APPROVED,
                'notes' => 'Verifikasi standar via form HTML berhasil dicatat.',
            ]
        );
        $webStore->assertRedirect(route('reports.show', $report));
        $webStore->assertSessionHas('success');

        $webAudit = $report->auditLogs()->latest('id')->first();
        $this->assertNotNull($webAudit);

        $webDelete = $this->actingAs($admin)->delete(route('reports.audit-logs.destroy', $webAudit));
        $webDelete->assertRedirect(route('reports.show', $report));
        $webDelete->assertSessionHas('success');
        $this->assertEquals('pending', $report->fresh()->status);
    }

    /**
     * [Fase 3B] Uji validasi HTTP 422 pada endpoint AuditLog (skor, tanggal masa depan, catatan, status).
     */
    public function test_audit_log_store_endpoint_rejects_invalid_payload(): void
    {
        $school = School::active()->first();
        $category = FacilityCategory::where('is_enabled', true)->first();
        $auditor = User::factory()->create(['role_enum' => UserRole::AuditorRelawan->value]);

        $report = DamageReport::create([
            'ticket_num' => 'RPT-3B-VAL-' . Str::random(4),
            'school_id' => $school->id,
            'category_id' => $category->id,
            'reporter_id' => $auditor->id,
            'title' => 'Pengujian Validasi Endpoint AuditLog',
            'description' => 'Memastikan payload tidak valid ditolak dengan 422.',
            'severity_level' => 3,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($auditor)->postJson(
            route('reports.audit-logs.store', $report),
            [
                'inspection_date' => now()->addDays(3)->toDateString(),
                'physical_score' => 6.5,
                'audit_status' => 'InvalidStatus',
                'notes' => 'Pendek',
            ]
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['inspection_date', 'physical_score', 'audit_status', 'notes']);
        $this->assertEquals(0, $report->auditLogs()->count());
    }

    /**
     * [Fase 3B] Uji endpoint detail, koreksi, dan pembatalan tiket DamageReport (kepemilikan & guard status).
     */
    public function test_damage_report_detail_update_and_cancel_endpoints_respect_ownership_and_status_guards(): void
    {
        Storage::fake('public');

        $school = School::active()->first();
        $category = FacilityCategory::where('is_enabled', true)->first();
        $reporter = User::factory()->create(['role_enum' => UserRole::PelaporGuru->value]);
        $otherUser = User::factory()->create(['role_enum' => UserRole::PelaporGuru->value]);
        $auditor = User::factory()->create(['role_enum' => UserRole::AuditorRelawan->value]);

        $report = DamageReport::create([
            'ticket_num' => 'RPT-3B-DTL-' . Str::random(4),
            'school_id' => $school->id,
            'category_id' => $category->id,
            'reporter_id' => $reporter->id,
            'title' => 'Laporan Awal Sebelum Koreksi',
            'description' => 'Deskripsi awal laporan yang masih berstatus pending.',
            'severity_level' => 3,
            'status' => 'pending',
        ]);

        $mediaPath = 'reports/media/cancel_cleanup_' . Str::random(6) . '.jpg';
        Storage::disk('public')->put($mediaPath, 'dummy binary');
        ReportMedia::create([
            'report_id' => $report->id,
            'media_path' => $mediaPath,
            'file_name' => 'bukti.jpg',
            'file_size' => 512,
            'mime_type' => 'image/jpeg',
            'is_verified_location' => true,
        ]);

        // 1. Detail laporan memuat relasi sekolah, kategori, media, dan audit_logs
        $this->actingAs($reporter)
            ->getJson(route('reports.show', $report))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.ticket_num', $report->ticket_num);

        // 2. Pengguna lain ditolak 403 saat mencoba ubah atau batalkan tiket
        $this->actingAs($otherUser)->patchJson(route('reports.update', $report), [
            'title' => 'Percobaan Ubah Tidak Sah',
            'description' => 'Pengubahan oleh user lain harus ditolak dengan 403.',
            'severity_level' => 4,
        ])->assertForbidden();
        $this->actingAs($otherUser)->deleteJson(route('reports.destroy', $report))->assertForbidden();

        // 3. Pelapor asli berhasil mengoreksi saat status pending
        $this->actingAs($reporter)->patchJson(route('reports.update', $report), [
            'category_id' => $category->id,
            'title' => 'Judul Laporan Setelah Dikoreksi',
            'description' => 'Deskripsi laporan diperbarui saat tiket masih pending.',
            'severity_level' => 4,
        ])->assertOk()->assertJsonPath('data.title', 'Judul Laporan Setelah Dikoreksi');

        // 4. Setelah verified, koreksi dan pembatalan ditolak 422
        $this->actingAs($auditor)->postJson(route('reports.audit-logs.store', $report), [
            'inspection_date' => now()->toDateString(),
            'physical_score' => 4.20,
            'audit_status' => AuditLog::STATUS_APPROVED,
            'notes' => 'Disetujui auditor untuk pengujian penguncian status.',
        ])->assertStatus(201);

        $this->actingAs($reporter)->patchJson(route('reports.update', $report), [
            'title' => 'Tidak Boleh Berubah Setelah Verified',
            'description' => 'Harus ditolak karena laporan sudah verified auditor.',
            'severity_level' => 5,
        ])->assertStatus(422)->assertJsonValidationErrors(['status']);

        $this->actingAs($reporter)
            ->deleteJson(route('reports.destroy', $report))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        // 5. Kembalikan ke pending (anulir audit) -> pelapor asli dapat membatalkan tiket & file media ikut terhapus
        $auditId = $report->auditLogs()->firstOrFail()->id;
        $this->actingAs($auditor)->deleteJson(route('reports.audit-logs.destroy', $auditId))->assertOk();

        $this->actingAs($reporter)
            ->deleteJson(route('reports.destroy', $report))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('damage_reports', ['id' => $report->id]);
        Storage::disk('public')->assertMissing($mediaPath);
    }

    /**
     * [Fase 3B] Uji kompatibilitas lintas domain VerifiedProjectLookupService (Domain 4) dengan data audit_logs & report_media.
     */
    public function test_verified_project_lookup_service_reads_audit_logs_and_report_media_accurately(): void
    {
        $school = School::active()->first();
        $category = FacilityCategory::where('is_enabled', true)->first();
        $auditor = User::factory()->create(['role_enum' => UserRole::AuditorRelawan->value]);

        $report = DamageReport::create([
            'ticket_num' => 'RPT-3B-CSR-' . Str::random(4),
            'school_id' => $school->id,
            'category_id' => $category->id,
            'reporter_id' => $auditor->id,
            'title' => 'Atap Ruang Belajar Rusak Berat',
            'description' => 'Integrasi laporan terverifikasi ke proyek renovasi dan lookup CSR.',
            'severity_level' => 4,
            'status' => 'pending',
        ]);

        ReportMedia::create([
            'report_id' => $report->id,
            'media_path' => 'reports/media/domain4_bridge_proof.jpg',
            'file_name' => 'domain4_bridge_proof.jpg',
            'file_size' => 20480,
            'mime_type' => 'image/jpeg',
            'is_verified_location' => true,
            'distance_meters' => 15,
        ]);

        AuditLog::create([
            'report_id' => $report->id,
            'auditor_id' => $auditor->id,
            'inspection_date' => '2026-12-01',
            'physical_score' => 1.25,
            'audit_status' => AuditLog::STATUS_APPROVED,
            'notes' => 'Hasil audit fisik memenuhi syarat kelayakan renovasi dan CSR.',
        ]);

        $report->update(['status' => 'in_repair']);

        $project = RepairProject::create([
            'project_code' => 'PRJ-3B-' . Str::random(5),
            'school_id' => $school->id,
            'report_id' => $report->id,
            'title' => 'Proyek Renovasi Uji Integrasi Domain 4',
            'description' => 'Proyek renovasi untuk memverifikasi query VerifiedProjectLookupService.',
            'status' => 'in_progress',
            'progress_pct' => 0,
            'target_pct' => 20,
            'budget_allocated' => 125000000,
            'budget_spent' => 0,
        ]);

        CostEstimate::create([
            'project_id' => $project->id,
            'facility_category_id' => $category->id,
            'item_code' => 'RAB-3B-01',
            'category_group' => 'Struktur Atap',
            'item_name' => 'Rangka Baja Ringan & Penutup Atap',
            'unit' => 'm2',
            'quantity' => 100,
            'unit_price' => 1250000,
            'total_price' => 125000000,
            'approval_status' => 'Approved',
        ]);

        $lookupService = app(VerifiedProjectLookupService::class);
        $dto = $lookupService->findById($project->id);

        $this->assertNotNull($dto);
        $this->assertEquals($project->project_code, $dto['project_code']);
        $this->assertEquals(125000000, $dto['rab_amount']);
        $this->assertEquals(75.0, $dto['damage_pct']);
        $this->assertStringContainsString('domain4_bridge_proof.jpg', $dto['image_url']);
    }
}
