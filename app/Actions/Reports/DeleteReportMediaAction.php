<?php

namespace App\Actions\Reports;

use App\Models\ReportMedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DeleteReportMediaAction
{
    /**
     * Hapus record media bukti dan berkas fisiknya secara atomik.
     */
    public function execute(ReportMedia $media): bool
    {
        $report = $media->damageReport;

        if ($report && in_array($report->status, ['in_repair', 'resolved'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Media bukti pada laporan yang sedang dalam renovasi atau sudah selesai tidak dapat dihapus.',
            ]);
        }

        $mediaPath = $media->media_path;

        $deleted = DB::transaction(fn (): bool => (bool) $media->delete());

        if ($deleted && ! empty($mediaPath)) {
            Storage::disk('public')->delete($mediaPath);
        }

        return $deleted;
    }
}
