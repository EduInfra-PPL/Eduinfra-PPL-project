<?php

namespace App\Actions\Pendanaan;

use App\Models\AidContribution;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Action DownloadWallOfDonorsDocumentAction (Domain 4 — PBI-11 Polish).
 * Menyediakan unduhan arsip dokumen BAP kontribusi CSR (berkas bukti fisik
 * apabila diunggah, atau dokumen arsip resmi Kemendikbudristek) serta
 * Surat Keterangan Fiskal Super Tax Deduction PMK-128.
 */
class DownloadWallOfDonorsDocumentAction
{
    public function downloadBap(string $transactionCode): StreamedResponse|Response
    {
        $contribution = AidContribution::query()
            ->with('campaign')
            ->where('transaction_code', $transactionCode)
            ->firstOrFail();

        if ($contribution->payment_proof && Storage::disk('public')->exists($contribution->payment_proof)) {
            return Storage::disk('public')->download(
                $contribution->payment_proof,
                basename($contribution->payment_proof)
            );
        }

        $safeCode = e($contribution->transaction_code);
        $safeDonor = e($contribution->donor_name);
        $safeUnit = e($contribution->donor_unit ?: 'Divisi CSR & TJSL');
        $safeStage = e($contribution->term_stage);
        $safeAmount = e($contribution->formatted_amount);
        $safeCampaign = e($contribution->campaign?->title ?? 'Program Revitalisasi Sekolah 3T');
        $safeDate = e($contribution->created_at?->setTimezone('Asia/Jakarta')->format('d M Y H:i').' WIB' ?? now()->format('d M Y'));

        $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Arsip BAP {$safeCode}</title>
<style>
body { font-family: Arial, sans-serif; color: #14171F; margin: 40px; line-height: 1.6; }
.header { border-bottom: 3px solid #FF5C2A; padding-bottom: 12px; margin-bottom: 24px; }
.badge { display: inline-block; background: #FFF1EB; color: #FF5C2A; padding: 4px 10px; font-weight: bold; font-size: 12px; border-radius: 6px; }
table { width: 100%; border-collapse: collapse; margin-top: 16px; }
td { padding: 8px 12px; border: 1px solid #E2E8F0; font-size: 14px; }
.label { width: 35%; font-weight: bold; background: #F8FAFC; }
</style>
</head>
<body>
<div class="header">
  <div class="badge">ARSIP DIGITAL KEMENDIKBUDRISTEK • EDUINFRA TRACKER</div>
  <h2>Berita Acara Pemeriksaan &amp; Penyaluran CSR ({$safeCode})</h2>
</div>
<table>
  <tr><td class="label">Kode Transaksi</td><td>{$safeCode}</td></tr>
  <tr><td class="label">Mitra Donatur</td><td>{$safeDonor} ({$safeUnit})</td></tr>
  <tr><td class="label">Program Sasaran</td><td>{$safeCampaign}</td></tr>
  <tr><td class="label">Tahap Penyaluran</td><td>{$safeStage}</td></tr>
  <tr><td class="label">Nilai Kontribusi</td><td><strong>{$safeAmount}</strong></td></tr>
  <tr><td class="label">Waktu Verifikasi</td><td>{$safeDate}</td></tr>
</table>
<p style="margin-top:24px;font-size:12px;color:#475569;">Dokumen ini diterbitkan otomatis dari Arsip Wall of Donors EduInfra Tracker dan tervalidasi audit BPKP.</p>
</body>
</html>
HTML;

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="BAP-'.$contribution->transaction_code.'.html"',
        ]);
    }

    public function downloadPmk128(): Response
    {
        $contributions = AidContribution::query()
            ->verified()
            ->orderByDesc('id')
            ->get();

        $totalAmount = 'Rp '.number_format((int) $contributions->sum('amount_or_goods'), 0, ',', '.');
        $donorCount = $contributions->pluck('donor_name')->unique()->count();
        $txCount = $contributions->count();
        $generatedAt = now('Asia/Jakarta')->format('d M Y H:i').' WIB';

        $rowsHtml = '';
        foreach ($contributions->take(20) as $item) {
            $rowsHtml .= '<tr>'
                .'<td>'.e($item->transaction_code).'</td>'
                .'<td>'.e($item->donor_name).'</td>'
                .'<td>'.e($item->term_stage).'</td>'
                .'<td>'.e($item->formatted_amount).'</td>'
                .'</tr>';
        }

        $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Surat Keterangan Fiskal Form PMK-128</title>
<style>
body { font-family: Arial, sans-serif; color: #14171F; margin: 40px; line-height: 1.6; }
.header { border-bottom: 3px solid #14171F; padding-bottom: 12px; margin-bottom: 20px; }
table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 13px; }
th, td { padding: 8px 10px; border: 1px solid #CBD5E1; text-align: left; }
th { background: #F1F5F9; }
</style>
</head>
<body>
<div class="header">
  <h2>Surat Keterangan Fiskal — Super Tax Deduction 200% (PMK-128 / PP 45/2019)</h2>
  <p>Dicetak oleh EduInfra Tracker pada {$generatedAt}</p>
</div>
<p>Total Kontribusi CSR Terverifikasi: <strong>{$totalAmount}</strong> ({$txCount} transaksi dari {$donorCount} mitra korporasi).</p>
<table>
  <thead>
    <tr><th>Kode Transaksi</th><th>Mitra Donatur</th><th>Tahap</th><th>Nominal</th></tr>
  </thead>
  <tbody>{$rowsHtml}</tbody>
</table>
</body>
</html>
HTML;

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="Form-PMK-128-EduInfra-'.date('Ymd').'.html"',
        ]);
    }
}
