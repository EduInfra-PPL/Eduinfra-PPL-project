<?php

namespace App\Actions\Fraud;

use App\Models\DamageReport;
use App\Models\DisputeTicket;
use App\Models\RepairProject;

/**
 * Menyiapkan data konteks formulir pelaporan indikasi fraud (proyek, laporan kerusakan, preview nomor tiket).
 */
class GetFraudReportFormContextAction
{
    /**
     * @return array<string, mixed>
     */
    public function execute(): array
    {
        $projects = RepairProject::query()
            ->with(['school.region', 'vendor'])
            ->orderByDesc('id')
            ->get()
            ->map(function (RepairProject $project) {
                $allocated = (int) ($project->budget_allocated ?? 0);
                $spent = (int) ($project->budget_spent ?? 0);

                return [
                    'id' => $project->id,
                    'code' => $project->project_code,
                    'title' => $project->title,
                    'school_name' => $project->school?->name ?? 'Sekolah 3T Terdaftar',
                    'region_name' => $project->school?->region?->name ?? 'Wilayah Koridor 3T',
                    'is_3t' => (bool) ($project->school?->region?->is_3t ?? true),
                    'vendor_name' => $project->vendor?->company_name ?? $project->contractor_name ?? 'Kontraktor Pelaksana',
                    'vendor_nib' => $project->vendor?->nib ?? $project->vendor?->license_num ?? 'LPJK Terverifikasi',
                    'surveyor_name' => $project->surveyor_name ?? 'Tim Sarpras & Pengawas Lapangan',
                    'progress_pct' => (float) ($project->progress_pct ?? 0),
                    'budget_allocated' => $allocated,
                    'budget_spent' => $spent,
                    'budget_locked' => max(0, $allocated - $spent),
                ];
            })
            ->values();

        $damageReports = DamageReport::query()
            ->with('school.region')
            ->orderByDesc('id')
            ->limit(30)
            ->get(['id', 'ticket_num', 'title', 'school_id']);

        return [
            'nextTicketCode' => DisputeTicket::nextTicketCode(),
            'projects' => $projects,
            'damageReports' => $damageReports,
            'violationTypes' => DisputeTicket::VIOLATION_TYPES,
        ];
    }
}
