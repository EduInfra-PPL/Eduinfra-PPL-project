<?php

namespace App\Actions\Reports;

use App\Models\DamageReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateDamageReportAction
{
    /**
     * Perbarui rincian laporan kerusakan selama tiket masih berstatus pending.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(DamageReport $report, array $data): DamageReport
    {
        if ($report->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => 'Laporan yang sudah diverifikasi, ditolak, atau masuk tahap renovasi tidak dapat diubah.',
            ]);
        }

        return DB::transaction(function () use ($report, $data): DamageReport {
            $report->update([
                'category_id' => $data['category_id'] ?? $report->category_id,
                'title' => $data['title'],
                'description' => $data['description'],
                'severity_level' => (int) $data['severity_level'],
            ]);

            return $report->fresh(['school.region', 'category', 'reporter']);
        });
    }
}
