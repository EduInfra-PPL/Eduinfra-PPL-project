<?php

namespace App\Http\Controllers;

use App\Actions\Reports\CreateAuditLogAction;
use App\Actions\Reports\DeleteAuditLogAction;
use App\Actions\Reports\UpdateAuditLogAction;
use App\Http\Requests\Reports\StoreAuditLogRequest;
use App\Http\Requests\Reports\UpdateAuditLogRequest;
use App\Models\AuditLog;
use App\Models\DamageReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Controller AuditLog (Domain 2: PBI-06 / SCRUM-32).
 * Mengatur endpoint HTTP pencatatan, koreksi, dan anulir log verifikasi audit lapangan.
 * Mematuhi prinsip Strict Thin Controller (< 20 baris per method) sesuai AGENT_RULE.md.
 */
class AuditLogController extends Controller
{
    /**
     * Simpan lembar hasil inspeksi lapangan baru dan sinkronkan status laporan.
     */
    public function store(
        StoreAuditLogRequest $request,
        DamageReport $report,
        CreateAuditLogAction $action
    ): JsonResponse|RedirectResponse {
        $auditLog = $action->execute($report, $request->validated(), $request->user()?->id);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Log verifikasi audit lapangan berhasil dicatat.',
                'data' => $auditLog,
            ], 201);
        }

        return redirect()->route('reports.show', $report)
            ->with('success', 'Log verifikasi audit lapangan berhasil dicatat.');
    }

    /**
     * Perbarui skor fisik, status keputusan, tanggal, atau catatan log audit.
     */
    public function update(
        UpdateAuditLogRequest $request,
        AuditLog $auditLog,
        UpdateAuditLogAction $action
    ): JsonResponse|RedirectResponse {
        $updated = $action->execute($auditLog, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Log verifikasi audit berhasil diperbarui.',
                'data' => $updated,
            ]);
        }

        return redirect()->route('reports.show', $updated->report_id)
            ->with('success', 'Log verifikasi audit berhasil diperbarui.');
    }

    /**
     * Anulir/hapus log audit yang keliru dan pulihkan status laporan terkait.
     */
    public function destroy(
        Request $request,
        AuditLog $auditLog,
        DeleteAuditLogAction $action
    ): JsonResponse|RedirectResponse {
        $reportId = $auditLog->report_id;
        $action->execute($auditLog);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Log verifikasi audit berhasil dianulir.',
            ]);
        }

        return redirect()->route('reports.show', $reportId)
            ->with('success', 'Log verifikasi audit berhasil dianulir.');
    }
}
