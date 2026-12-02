<?php

namespace App\Actions\Reports\Concerns;

use App\Models\AuditLog;
use App\Models\DamageReport;

trait SyncsReportAuditStatus
{
    /**
     * Sinkronkan status tiket damage_reports berdasarkan log audit terbaru.
     * Tidak menimpa laporan yang sudah masuk tahap renovasi ('in_repair' / 'resolved').
     */
    protected function syncReportStatusFromLatestAudit(?DamageReport $report): void
    {
        if (! $report) {
            return;
        }

        if (in_array($report->status, ['in_repair', 'resolved'], true)) {
            return;
        }

        $latestAudit = $report->auditLogs()
            ->orderByDesc('inspection_date')
            ->orderByDesc('id')
            ->first();

        $nextStatus = match ($latestAudit?->audit_status) {
            AuditLog::STATUS_APPROVED => 'verified',
            AuditLog::STATUS_REJECTED => 'rejected',
            default => 'pending',
        };

        $report->update(['status' => $nextStatus]);
    }
}
