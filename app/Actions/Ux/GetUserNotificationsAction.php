<?php

namespace App\Actions\Ux;

use App\Enums\UserRole;
use App\Models\AidCampaign;
use App\Models\AidContribution;
use App\Models\DamageReport;
use App\Models\Disbursement;
use App\Models\DisputeTicket;
use App\Models\ReportMedia;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * Mengagregasi notifikasi lintas modul sesuai peran RBAC pengguna yang sedang masuk.
 */
class GetUserNotificationsAction
{
    public const SESSION_READ_KEY = 'ux_notifications_read_at';

    /**
     * @return array{
     *     unread_count: int,
     *     is_marked_read: bool,
     *     role_label: string,
     *     items: array<int, array{id: string, title: string, message: string, level: string, url: string, time: string}>
     * }
     */
    public function execute(User $user): array
    {
        $items = match ($user->role_enum) {
            UserRole::AdminDinas->value => $this->forAdminDinas($user),
            UserRole::AuditorRelawan->value => $this->forAuditorRelawan(),
            UserRole::MitraCsr->value => $this->forMitraCsr($user),
            default => $this->forPelaporGuru($user),
        };

        $readAt = session(self::SESSION_READ_KEY);
        $isMarkedRead = is_string($readAt) && $readAt !== '';

        return [
            'unread_count' => $isMarkedRead ? 0 : count($items),
            'is_marked_read' => $isMarkedRead,
            'role_label' => UserRole::tryFrom((string) $user->role_enum)?->label() ?? 'Pengguna',
            'items' => $items,
        ];
    }

    /**
     * @return array<int, array{id: string, title: string, message: string, level: string, url: string, time: string}>
     */
    private function forAdminDinas(User $user): array
    {
        if (! ($user->is_verified ?? true)) {
            return $this->pendingVerificationNotice();
        }

        $items = [];

        if (Schema::hasTable('users')) {
            $pendingUsers = User::query()->where('is_verified', false)->count();
            if ($pendingUsers > 0) {
                $items[] = [
                    'id' => 'admin-pending-users',
                    'title' => "{$pendingUsers} Akun Menunggu Persetujuan",
                    'message' => 'Verifikasi pendaftar baru dari sekolah 3T, auditor, atau mitra CSR.',
                    'level' => 'warning',
                    'url' => route('admin.registrations.index'),
                    'time' => 'Terbaru',
                ];
            }
        }

        if (Schema::hasTable('dispute_tickets')) {
            $activeFraud = DisputeTicket::query()
                ->whereIn('status', [DisputeTicket::STATUS_OPEN, DisputeTicket::STATUS_UNDER_INVESTIGATION])
                ->count();
            if ($activeFraud > 0) {
                $items[] = [
                    'id' => 'admin-fraud-tickets',
                    'title' => "{$activeFraud} Tiket Dugaan Fraud Aktif",
                    'message' => 'Perlu peninjauan konsol investigasi dan tindak lanjut protokol.',
                    'level' => 'urgent',
                    'url' => route('fraud.index'),
                    'time' => 'Prioritas',
                ];
            }
        }

        if (Schema::hasTable('damage_reports')) {
            $pendingReports = DamageReport::query()->where('status', 'Pending')->count();
            if ($pendingReports > 0) {
                $items[] = [
                    'id' => 'admin-pending-reports',
                    'title' => "{$pendingReports} Laporan Kerusakan Pending",
                    'message' => 'Menunggu validasi lapangan sebelum masuk antrean renovasi.',
                    'level' => 'info',
                    'url' => route('reports.index', ['status' => 'Pending']),
                    'time' => 'Antrean',
                ];
            }
        }

        if (Schema::hasTable('disbursements')) {
            $missingTax = Disbursement::query()->whereNull('tax_invoice_file')->count();
            if ($missingTax > 0) {
                $items[] = [
                    'id' => 'admin-tax-invoice',
                    'title' => "{$missingTax} Pencairan Belum Lampirkan e-Faktur",
                    'message' => 'Unggah faktur pajak susulan pada ledger pencairan anggaran.',
                    'level' => 'warning',
                    'url' => route('pendanaan.pencairan'),
                    'time' => 'Domain 4',
                ];
            }
        }

        return $items;
    }

    /**
     * @return array<int, array{id: string, title: string, message: string, level: string, url: string, time: string}>
     */
    private function forAuditorRelawan(): array
    {
        $items = [];

        if (Schema::hasTable('damage_reports')) {
            $pendingReports = DamageReport::query()->where('status', 'Pending')->count();
            if ($pendingReports > 0) {
                $items[] = [
                    'id' => 'auditor-pending-reports',
                    'title' => "{$pendingReports} Tiket Menunggu Visitasi",
                    'message' => 'Laporan kerusakan baru siap dilakukan inspeksi fisik di lapangan.',
                    'level' => 'warning',
                    'url' => route('reports.index', ['status' => 'Pending']),
                    'time' => 'Visitasi',
                ];
            }
        }

        if (Schema::hasTable('report_media')) {
            $flaggedMedia = ReportMedia::query()
                ->whereNotNull('exif_lat')
                ->whereNotNull('exif_lng')
                ->where('is_verified_location', false)
                ->count();
            if ($flaggedMedia > 0) {
                $items[] = [
                    'id' => 'auditor-flagged-gps',
                    'title' => "{$flaggedMedia} Foto Terindikasi Anomali GPS",
                    'message' => 'Koordinat EXIF foto berada di luar radius geofence sekolah 250m.',
                    'level' => 'urgent',
                    'url' => route('reports.index'),
                    'time' => 'Geofence',
                ];
            }
        }

        if (Schema::hasTable('dispute_tickets')) {
            $activeFraud = DisputeTicket::query()
                ->whereIn('status', [DisputeTicket::STATUS_OPEN, DisputeTicket::STATUS_UNDER_INVESTIGATION])
                ->count();
            if ($activeFraud > 0) {
                $items[] = [
                    'id' => 'auditor-fraud-open',
                    'title' => "{$activeFraud} Kasus Investigasi Fraud",
                    'message' => 'Buka konsol investigasi untuk melengkapi bukti forensik digital.',
                    'level' => 'urgent',
                    'url' => route('fraud.index'),
                    'time' => 'Audit',
                ];
            }
        }

        return $items;
    }

    /**
     * @return array<int, array{id: string, title: string, message: string, level: string, url: string, time: string}>
     */
    private function forMitraCsr(User $user): array
    {
        $items = [];

        if (Schema::hasTable('aid_campaigns')) {
            $openCampaigns = AidCampaign::query()->where('status', 'Open')->count();
            if ($openCampaigns > 0) {
                $items[] = [
                    'id' => 'csr-open-campaigns',
                    'title' => "{$openCampaigns} Kampanye CSR Terbuka",
                    'message' => 'Sekolah 3T terverifikasi membutuhkan komitmen dukungan pendanaan.',
                    'level' => 'info',
                    'url' => route('pendanaan.index'),
                    'time' => 'Aktif',
                ];
            }
        }

        if (Schema::hasTable('aid_contributions')) {
            $myContributions = AidContribution::query()->where('donor_id', $user->id)->count();
            $items[] = [
                'id' => 'csr-wall-of-donors',
                'title' => $myContributions > 0
                    ? "{$myContributions} Kontribusi CSR Anda Tercatat"
                    : 'Pantau Transparansi Wall of Donors',
                'message' => 'Unduh arsip BAP kontribusi dan sertifikat fiskal Form PMK-128.',
                'level' => 'success',
                'url' => route('pendanaan.wall-of-donors'),
                'time' => 'PMK-128',
            ];
        }

        return $items;
    }

    /**
     * @return array<int, array{id: string, title: string, message: string, level: string, url: string, time: string}>
     */
    private function forPelaporGuru(User $user): array
    {
        if (! ($user->is_verified ?? true)) {
            return $this->pendingVerificationNotice();
        }

        $items = [];

        if (Schema::hasTable('damage_reports')) {
            $latestReports = DamageReport::query()
                ->where('reporter_id', $user->id)
                ->latest('id')
                ->limit(3)
                ->get(['id', 'ticket_num', 'title', 'status']);

            foreach ($latestReports as $report) {
                $items[] = [
                    'id' => 'guru-report-' . $report->id,
                    'title' => "{$report->ticket_num} • {$report->status}",
                    'message' => $report->title,
                    'level' => $report->status === 'Pending' ? 'warning' : 'success',
                    'url' => route('reports.show', $report),
                    'time' => 'Laporan Anda',
                ];
            }
        }

        if ($items === []) {
            $items[] = [
                'id' => 'guru-create-report',
                'title' => 'Laporkan Kerusakan Fasilitas Sekolah',
                'message' => 'Unggah foto kondisi sekolah beserta koordinat EXIF untuk verifikasi 3T.',
                'level' => 'info',
                'url' => route('reports.create'),
                'time' => 'Siap',
            ];
        }

        return $items;
    }

    /**
     * @return array<int, array{id: string, title: string, message: string, level: string, url: string, time: string}>
     */
    private function pendingVerificationNotice(): array
    {
        return [[
            'id' => 'account-pending',
            'title' => 'Akun Menunggu Verifikasi Admin Dinas',
            'message' => 'Sebagian fitur lanjutan terbuka otomatis setelah akun disetujui.',
            'level' => 'warning',
            'url' => route('dashboard'),
            'time' => 'Status Akun',
        ]];
    }
}
