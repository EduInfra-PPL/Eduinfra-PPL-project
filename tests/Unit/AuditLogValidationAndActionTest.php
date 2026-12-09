<?php

namespace Tests\Unit;

use App\Actions\Reports\CreateAuditLogAction;
use App\Actions\Reports\DeleteAuditLogAction;
use App\Actions\Reports\UpdateAuditLogAction;
use App\Enums\UserRole;
use App\Http\Requests\Reports\StoreAuditLogRequest;
use App\Http\Requests\Reports\UpdateAuditLogRequest;
use App\Models\AuditLog;
use App\Models\DamageReport;
use App\Models\FacilityCategory;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class AuditLogValidationAndActionTest extends TestCase
{
    use DatabaseTransactions;

    private function makeDummyReport(string $ticketNum, string $status = 'pending'): array
    {
        $school = School::active()->first();
        $category = FacilityCategory::where('is_enabled', true)->first();
        $auditor = User::factory()->create(['role_enum' => UserRole::AuditorRelawan->value]);

        $report = DamageReport::create([
            'ticket_num' => $ticketNum,
            'school_id' => $school->id,
            'category_id' => $category->id,
            'reporter_id' => $auditor->id,
            'title' => 'Laporan Uji Action PBI-06',
            'description' => 'Deskripsi lengkap pengujian Action & Sinkronisasi AuditLog.',
            'severity_level' => 4,
            'status' => $status,
        ]);

        return [$report, $auditor];
    }

    /**
     * 1. Uji otorisasi RBAC pada StoreAuditLogRequest & UpdateAuditLogRequest.
     */
    public function test_audit_log_requests_authorize_only_auditor_and_admin_dinas(): void
    {
        $auditor = (new User())->forceFill(['role_enum' => UserRole::AuditorRelawan->value]);
        $admin = (new User())->forceFill(['role_enum' => UserRole::AdminDinas->value]);
        $pelapor = (new User())->forceFill(['role_enum' => UserRole::PelaporGuru->value]);
        $mitra = (new User())->forceFill(['role_enum' => UserRole::MitraCsr->value]);

        foreach ([StoreAuditLogRequest::class, UpdateAuditLogRequest::class] as $requestClass) {
            $reqAuditor = new $requestClass();
            $reqAuditor->setUserResolver(fn () => $auditor);
            $this->assertTrue($reqAuditor->authorize());

            $reqAdmin = new $requestClass();
            $reqAdmin->setUserResolver(fn () => $admin);
            $this->assertTrue($reqAdmin->authorize());

            $reqPelapor = new $requestClass();
            $reqPelapor->setUserResolver(fn () => $pelapor);
            $this->assertFalse($reqPelapor->authorize());

            $reqMitra = new $requestClass();
            $reqMitra->setUserResolver(fn () => $mitra);
            $this->assertFalse($reqMitra->authorize());

            $reqGuest = new $requestClass();
            $reqGuest->setUserResolver(fn () => null);
            $this->assertFalse($reqGuest->authorize());
        }
    }

    /**
     * 2. Uji aturan validasi skor fisik (0.0-5.0), status audit, tanggal, & catatan.
     */
    public function test_store_audit_log_request_validates_score_range_status_and_notes(): void
    {
        $request = new StoreAuditLogRequest();
        $rules = $request->rules();
        $messages = $request->messages();

        $validValidator = Validator::make([
            'inspection_date' => '2026-12-02',
            'physical_score' => 4.5,
            'audit_status' => AuditLog::STATUS_APPROVED,
            'notes' => 'Kondisi atap rusak berat sesuai foto lapangan.',
        ], $rules, $messages);
        $this->assertFalse($validValidator->fails());

        $invalidScoreHigh = Validator::make([
            'inspection_date' => '2026-12-02',
            'physical_score' => 5.5,
            'audit_status' => AuditLog::STATUS_APPROVED,
            'notes' => 'Catatan inspeksi valid minimal sepuluh karakter.',
        ], $rules, $messages);
        $this->assertTrue($invalidScoreHigh->fails());
        $this->assertArrayHasKey('physical_score', $invalidScoreHigh->errors()->toArray());

        $invalidMultiple = Validator::make([
            'inspection_date' => 'bukan-tanggal',
            'physical_score' => -1,
            'audit_status' => 'UnknownStatus',
            'notes' => 'Pendek',
        ], $rules, $messages);
        $this->assertTrue($invalidMultiple->fails());
        $errors = $invalidMultiple->errors()->toArray();
        $this->assertArrayHasKey('inspection_date', $errors);
        $this->assertArrayHasKey('physical_score', $errors);
        $this->assertArrayHasKey('audit_status', $errors);
        $this->assertArrayHasKey('notes', $errors);

        $futureDateValidator = Validator::make([
            'inspection_date' => now()->addDays(2)->toDateString(),
            'physical_score' => 4.0,
            'audit_status' => AuditLog::STATUS_APPROVED,
            'notes' => 'Catatan inspeksi tanggal masa depan harus ditolak.',
        ], $rules, $messages);
        $this->assertTrue($futureDateValidator->fails());
        $this->assertArrayHasKey('inspection_date', $futureDateValidator->errors()->toArray());
    }

    /**
     * 3. Uji CreateAuditLogAction menyinkronkan status damage_reports secara otomatis.
     */
    public function test_create_audit_log_action_syncs_damage_report_status(): void
    {
        $action = app(CreateAuditLogAction::class);

        [$reportApprove, $auditor] = $this->makeDummyReport('RPT-UNIT-AUD-01');
        $logApproved = $action->execute($reportApprove, [
            'inspection_date' => '2026-12-02',
            'physical_score' => 4.75,
            'audit_status' => AuditLog::STATUS_APPROVED,
            'notes' => 'Kerusakan terverifikasi valid di lokasi.',
        ], $auditor->id);

        $this->assertEquals('4.75', (string) $logApproved->physical_score);
        $this->assertEquals('verified', $reportApprove->fresh()->status);

        [$reportReject] = $this->makeDummyReport('RPT-UNIT-AUD-02');
        $action->execute($reportReject, [
            'inspection_date' => '2026-12-02',
            'physical_score' => 1.0,
            'audit_status' => AuditLog::STATUS_REJECTED,
            'notes' => 'Tidak ditemukan kerusakan sesuai laporan.',
        ], $auditor->id);

        $this->assertEquals('rejected', $reportReject->fresh()->status);

        [$reportReview] = $this->makeDummyReport('RPT-UNIT-AUD-03', 'verified');
        $action->execute($reportReview, [
            'inspection_date' => '2026-12-02',
            'physical_score' => 3.0,
            'audit_status' => AuditLog::STATUS_NEEDS_REVIEW,
            'notes' => 'Membutuhkan verifikasi tambahan di lapangan.',
        ], $auditor->id);

        $this->assertEquals('pending', $reportReview->fresh()->status);
    }

    /**
     * 4. Uji UpdateAuditLogAction memperbarui data & menyinkronkan ulang status laporan.
     */
    public function test_update_audit_log_action_updates_fields_and_resyncs_report_status(): void
    {
        $createAction = app(CreateAuditLogAction::class);
        $updateAction = app(UpdateAuditLogAction::class);

        [$report, $auditor] = $this->makeDummyReport('RPT-UNIT-AUD-04');
        $auditLog = $createAction->execute($report, [
            'inspection_date' => '2026-12-01',
            'physical_score' => 2.5,
            'audit_status' => AuditLog::STATUS_NEEDS_REVIEW,
            'notes' => 'Masih menunggu dokumen tambahan sekolah.',
        ], $auditor->id);

        $this->assertEquals('pending', $report->fresh()->status);

        $updated = $updateAction->execute($auditLog, [
            'inspection_date' => '2026-12-02',
            'physical_score' => 4.25,
            'audit_status' => AuditLog::STATUS_APPROVED,
            'notes' => 'Dokumen lengkap, kerusakan dinyatakan valid.',
        ]);

        $this->assertEquals('4.25', (string) $updated->physical_score);
        $this->assertEquals(AuditLog::STATUS_APPROVED, $updated->audit_status);
        $this->assertEquals('verified', $report->fresh()->status);
    }

    /**
     * 5. Uji DeleteAuditLogAction memulihkan status laporan berdasarkan audit tersisa / pending.
     */
    public function test_delete_audit_log_action_reverts_report_status_accurately(): void
    {
        $createAction = app(CreateAuditLogAction::class);
        $deleteAction = app(DeleteAuditLogAction::class);

        [$report, $auditor] = $this->makeDummyReport('RPT-UNIT-AUD-05');

        $olderApproved = $createAction->execute($report, [
            'inspection_date' => '2026-12-01',
            'physical_score' => 4.5,
            'audit_status' => AuditLog::STATUS_APPROVED,
            'notes' => 'Inspeksi awal valid memenuhi syarat.',
        ], $auditor->id);
        $this->assertEquals('verified', $report->fresh()->status);

        $newerRejected = $createAction->execute($report, [
            'inspection_date' => '2026-12-02',
            'physical_score' => 1.5,
            'audit_status' => AuditLog::STATUS_REJECTED,
            'notes' => 'Koreksi sementara ditolak untuk cek ulang.',
        ], $auditor->id);
        $this->assertEquals('rejected', $report->fresh()->status);

        // Hapus audit terbaru -> status kembali ke audit sebelumnya (Approved -> verified)
        $deleteAction->execute($newerRejected);
        $this->assertEquals('verified', $report->fresh()->status);

        // Hapus satu-satunya audit tersisa -> status kembali ke pending
        $deleteAction->execute($olderApproved);
        $this->assertEquals('pending', $report->fresh()->status);
    }

    /**
     * 6. Uji proteksi agar laporan berstatus in_repair atau resolved tidak tertimpa oleh sinkronisasi audit.
     */
    public function test_sync_does_not_overwrite_in_repair_or_resolved_reports(): void
    {
        $createAction = app(CreateAuditLogAction::class);
        $deleteAction = app(DeleteAuditLogAction::class);

        [$reportInRepair, $auditor] = $this->makeDummyReport('RPT-UNIT-AUD-06', 'in_repair');
        $audit = $createAction->execute($reportInRepair, [
            'inspection_date' => '2026-12-02',
            'physical_score' => 4.0,
            'audit_status' => AuditLog::STATUS_NEEDS_REVIEW,
            'notes' => 'Catatan evaluasi berkala selama proyek berjalan.',
        ], $auditor->id);

        $this->assertEquals('in_repair', $reportInRepair->fresh()->status);

        $deleteAction->execute($audit);
        $this->assertEquals('in_repair', $reportInRepair->fresh()->status);
    }
}
