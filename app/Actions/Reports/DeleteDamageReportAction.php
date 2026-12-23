<?php

namespace App\Actions\Reports;

use App\Models\DamageReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DeleteDamageReportAction
{
    /**
     * Batalkan tiket laporan berstatus pending beserta lampiran media terkait secara atomik.
     */
    public function execute(DamageReport $report): string
    {
        [$ticketNumber, $mediaPaths] = DB::transaction(function () use ($report): array {
            $lockedReport = DamageReport::query()
                ->whereKey($report->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedReport->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya tiket laporan berstatus pending yang dapat dibatalkan.',
                ]);
            }

            if ($lockedReport->repairProjects()->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Tiket laporan yang sudah terhubung dengan proyek renovasi tidak dapat dibatalkan.',
                ]);
            }

            $paths = $lockedReport->media()->pluck('media_path')->filter()->all();
            $ticket = $lockedReport->ticket_num;

            $lockedReport->media()->delete();
            $lockedReport->delete();

            return [$ticket, $paths];
        });

        if ($mediaPaths !== []) {
            Storage::disk('public')->delete($mediaPaths);
        }

        return $ticketNumber;
    }
}
