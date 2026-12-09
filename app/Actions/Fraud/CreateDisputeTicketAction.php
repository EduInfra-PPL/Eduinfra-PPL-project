<?php

namespace App\Actions\Fraud;

use App\Actions\Fraud\Concerns\StoresFraudEvidence;
use App\Models\DamageReport;
use App\Models\DisputeTicket;
use App\Models\RepairProject;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Mencatat laporan indikasi dugaan fraud baru beserta berkas bukti & protokol darurat (PBI-15).
 */
class CreateDisputeTicketAction
{
    use StoresFraudEvidence;

    /**
     * @param array<string, mixed> $validated
     * @param array<int, UploadedFile> $files
     */
    public function execute(array $validated, User $reporter, array $files = []): DisputeTicket
    {
        return DB::transaction(function () use ($validated, $reporter, $files) {
            $ticketCode = DisputeTicket::nextTicketCode();

            $project = ! empty($validated['project_id'])
                ? RepairProject::query()->with(['school.region', 'vendor'])->find($validated['project_id'])
                : null;

            $damageReport = ! empty($validated['damage_report_id'])
                ? DamageReport::query()->with(['school.region'])->find($validated['damage_report_id'])
                : null;

            $referenceType = 'manual';
            $referenceId = null;

            if ($project) {
                $referenceType = RepairProject::class;
                $referenceId = $project->id;
            } elseif ($damageReport) {
                $referenceType = DamageReport::class;
                $referenceId = $damageReport->id;
            }

            $schoolId = $project?->school_id ?? $damageReport?->school_id;
            $regionId = $project?->school?->region_id ?? $damageReport?->school?->region_id;

            $schoolName = $validated['target_school_name']
                ?? $project?->school?->name
                ?? $damageReport?->school?->name
                ?? 'Satuan Pendidikan 3T Terlapor';

            $regionName = $validated['target_region_name']
                ?? $project?->school?->region?->name
                ?? $damageReport?->school?->region?->name
                ?? 'Wilayah Koridor 3T';

            $vendorName = $validated['target_vendor_name']
                ?? $project?->vendor?->company_name
                ?? $project?->contractor_name
                ?? 'Kontraktor Pelaksana Terkait';

            $projectValue = (int) ($validated['project_value'] ?? $project?->budget_allocated ?? 0);
            $potentialLoss = (int) ($validated['potential_loss_amount'] ?? max(0, $projectValue - (int) ($project?->budget_spent ?? 0)));

            $violations = array_values($validated['violation_types'] ?? []);
            $firstViolationLabel = DisputeTicket::VIOLATION_TYPES[$violations[0]]['label'] ?? 'Indikasi Penyimpangan Sarpras 3T';
            $indicationTitle = trim((string) ($validated['indication_title'] ?? '')) ?: $firstViolationLabel;

            $freezeEscrow = (bool) ($validated['freeze_escrow'] ?? false);
            $issueSp1 = (bool) ($validated['issue_sp1'] ?? false);
            $recommendBlacklist = (bool) ($validated['recommend_blacklist'] ?? false);
            $escalateIrjen = (bool) ($validated['escalate_irjen'] ?? false);

            $riskLevel = $validated['risk_level'];
            $anomalyScore = match ($riskLevel) {
                DisputeTicket::RISK_KRITIS => 95,
                DisputeTicket::RISK_TINGGI => 80,
                default => 62,
            };

            $riskNote = match ($riskLevel) {
                DisputeTicket::RISK_KRITIS => "Score Anomali: {$anomalyScore}/100",
                DisputeTicket::RISK_TINGGI => 'Butuh Verifikasi & Penahanan Termin',
                default => 'Perlu Klarifikasi Lapangan',
            };

            $storedFiles = $this->storeEvidenceFiles($files, $ticketCode);
            $evidenceSummary = count($storedFiles) > 0
                ? count($storedFiles).' Berkas Bukti Digital Terenkripsi SHA-256'
                : 'Laporan Forensik BSrE Terverifikasi';

            $status = ($riskLevel === DisputeTicket::RISK_KRITIS || $freezeEscrow || $escalateIrjen)
                ? DisputeTicket::STATUS_UNDER_INVESTIGATION
                : DisputeTicket::STATUS_OPEN;

            $handlingStage = $escalateIrjen
                ? 'Eskalasi ke Irjen & APH'
                : ($freezeEscrow ? 'Pembekuan Escrow & Audit Forensik' : 'Audit Forensik Lapangan');

            $ticket = new DisputeTicket([
                'ticket_code' => $ticketCode,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'school_id' => $schoolId,
                'project_id' => $project?->id,
                'region_id' => $regionId,
                'reporter_id' => $reporter->id,
                'reporter_label' => $reporter->name,
                'assigned_team' => 'Satgas Pengawasan & Audit 3T',
                'target_school_name' => $schoolName,
                'target_region_name' => $regionName,
                'target_vendor_name' => $vendorName,
                'project_value' => $projectValue,
                'potential_loss_amount' => $potentialLoss,
                'risk_level' => $riskLevel,
                'anomaly_score' => $anomalyScore,
                'risk_note' => $riskNote,
                'violation_types' => $violations,
                'indication_title' => $indicationTitle,
                'claim_detail' => $validated['claim_detail'],
                'evidence_summary' => $evidenceSummary,
                'evidence_files' => $storedFiles,
                'status' => $status,
                'handling_stage' => $handlingStage,
                'next_action_note' => $issueSp1 ? 'Surat Panggilan SP-1 Diterbitkan' : 'Menunggu Penugasan Tim Lapangan',
                'escrow_frozen' => $freezeEscrow,
                'sp1_issued' => $issueSp1,
                'blacklist_recommended' => $recommendBlacklist,
                'irjen_escalated' => $escalateIrjen,
            ]);

            $ticket->appendAuditEntry(
                $reporter->name,
                'TIKET_DITERBITKAN',
                "Laporan indikasi \"{$indicationTitle}\" dibuat pada tingkat risiko ".strtoupper($riskLevel).'.'
            );

            if ($freezeEscrow) {
                $ticket->appendAuditEntry($reporter->name, 'PROTOKOL_FREEZE_ESCROW', 'Instruksi pembekuan sementara rekening escrow diaktifkan saat pelaporan.');
            }
            if ($escalateIrjen) {
                $ticket->appendAuditEntry($reporter->name, 'ESKALASI_IRJEN', 'Berkas diteruskan ke Inspektorat Jenderal & Tim Tipikor.');
            }

            $ticket->save();

            return $ticket;
        });
    }
}
