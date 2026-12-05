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
        if ($report->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => 'Hanya tiket laporan berstatus pending yang dapat dibatalkan.',
            ]);
        }

        $ticketNumber = $report->ticket_num;

        $mediaPaths = DB::transaction(function () use ($report): array {
            $paths = $report->media()->pluck('media_path')->filter()->all();

            $report->media()->delete();
            $report->delete();

            return $paths;
        });

        if ($mediaPaths !== []) {
            Storage::disk('public')->delete($mediaPaths);
        }

        return $ticketNumber;
    }
}
