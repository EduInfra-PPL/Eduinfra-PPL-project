<?php

namespace App\Actions\Pendanaan;

use App\Models\Disbursement;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Action ExportDisbursementsAction (Domain 4 — PBI-12 Polish).
 * Mengekspor rekapitulasi mutasi pencairan anggaran vendor ke file CSV (UTF-8 BOM)
 * agar siap dibuka langsung di Microsoft Excel maupun sistem audit BPKP.
 */
class ExportDisbursementsAction
{
    public function execute(): StreamedResponse
    {
        $disbursements = Disbursement::query()
            ->with(['project.school', 'authorizer'])
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('disbursed_at')
            ->orderByDesc('id')
            ->get();

        $filename = 'rekapitulasi-mutasi-pencairan-'.date('Ymd-His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($disbursements): void {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Transaksi',
                'Waktu Pencairan',
                'Kode Proyek',
                'Sekolah Sasaran',
                'Vendor Kontraktor',
                'Rekening Vendor',
                'Tahap Termin',
                'Nominal (Rp)',
                'Status',
                'Otorisator (PPK)',
                'Berkas Kuitansi / BAP',
                'Berkas e-Faktur Pajak',
            ]);

            foreach ($disbursements as $d) {
                fputcsv($handle, [
                    $d->transaction_code,
                    $d->disbursed_at ? $d->disbursed_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s').' WIB' : ($d->created_at?->format('Y-m-d H:i:s') ?? '-'),
                    $d->project?->project_code ?? '-',
                    $d->project?->school?->name ?? ($d->project?->title ?? 'Sekolah Sasaran 3T'),
                    $d->vendor_name ?: ($d->project?->contractor_name ?: '-'),
                    $d->vendor_bank_account ?: '-',
                    $d->stage_label,
                    $d->amount,
                    strtoupper($d->status),
                    $d->authorizer?->name ?? 'Sistem / PPK',
                    $d->receipt_file ? basename($d->receipt_file) : '-',
                    $d->tax_invoice_file ? basename($d->tax_invoice_file) : 'Belum Dilampirkan',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
