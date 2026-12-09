<?php

namespace App\Actions\Reports;

use App\Actions\Reports\Concerns\SyncsReportAuditStatus;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

class DeleteAuditLogAction
{
    use SyncsReportAuditStatus;

    /**
     * Anulir/hapus log audit yang keliru dan pulihkan status laporan berdasarkan audit tersisa.
     */
    public function execute(AuditLog $auditLog): bool
    {
        return DB::transaction(function () use ($auditLog) {
            $report = $auditLog->damageReport;
            $deleted = (bool) $auditLog->delete();

            $this->syncReportStatusFromLatestAudit($report);

            return $deleted;
        });
    }
}
