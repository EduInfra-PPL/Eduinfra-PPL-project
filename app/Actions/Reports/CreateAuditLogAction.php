<?php

namespace App\Actions\Reports;

use App\Actions\Reports\Concerns\SyncsReportAuditStatus;
use App\Models\AuditLog;
use App\Models\DamageReport;
use Illuminate\Support\Facades\DB;

class CreateAuditLogAction
{
    use SyncsReportAuditStatus;

    /**
     * Catat hasil inspeksi lapangan baru oleh auditor dan sinkronkan status laporan.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(DamageReport $report, array $data, ?int $auditorId = null): AuditLog
    {
        return DB::transaction(function () use ($report, $data, $auditorId) {
            $auditLog = AuditLog::create([
                'report_id' => $report->id,
                'auditor_id' => $auditorId ?? auth()->id(),
                'inspection_date' => $data['inspection_date'],
                'physical_score' => round((float) $data['physical_score'], 2),
                'audit_status' => $data['audit_status'],
                'notes' => $data['notes'],
            ]);

            $this->syncReportStatusFromLatestAudit($report);

            return $auditLog->fresh(['auditor', 'damageReport']);
        });
    }
}
