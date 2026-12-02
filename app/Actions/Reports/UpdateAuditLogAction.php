<?php

namespace App\Actions\Reports;

use App\Actions\Reports\Concerns\SyncsReportAuditStatus;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

class UpdateAuditLogAction
{
    use SyncsReportAuditStatus;

    /**
     * Perbarui skor, tanggal, status, atau catatan log audit dan sinkronkan status laporan.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(AuditLog $auditLog, array $data): AuditLog
    {
        return DB::transaction(function () use ($auditLog, $data) {
            $auditLog->update([
                'inspection_date' => $data['inspection_date'],
                'physical_score' => round((float) $data['physical_score'], 2),
                'audit_status' => $data['audit_status'],
                'notes' => $data['notes'],
            ]);

            $this->syncReportStatusFromLatestAudit($auditLog->damageReport);

            return $auditLog->fresh(['auditor', 'damageReport']);
        });
    }
}
