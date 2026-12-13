<?php

namespace App\Actions\Ux;

use App\Enums\UserRole;
use App\Models\AidCampaign;
use App\Models\DamageReport;
use App\Models\DisputeTicket;
use App\Models\RepairProject;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * Pencarian lintas domain terpadu (Omni Search Navbar) yang menghormati batas peran RBAC.
 */
class SearchOmniCatalogAction
{
    /**
     * @return array{
     *     query: string,
     *     total: int,
     *     groups: array<int, array{key: string, label: string, items: array<int, array<string, string>>}>
     * }
     */
    public function execute(string $keyword, User $user): array
    {
        $query = trim($keyword);
        $shortcuts = $this->matchingShortcuts($query, $user);

        if ($query === '') {
            return [
                'query' => '',
                'total' => count($shortcuts),
                'groups' => $shortcuts ? [['key' => 'shortcuts', 'label' => 'Pintasan Modul', 'items' => $shortcuts]] : [],
            ];
        }

        $likePattern = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($query)) . '%';
        $groups = [];

        if ($shortcuts !== []) {
            $groups[] = ['key' => 'shortcuts', 'label' => 'Pintasan Modul', 'items' => $shortcuts];
        }

        foreach ([
            ['schools', 'Sekolah 3T', $this->searchSchools($likePattern, $user)],
            ['reports', 'Tiket Kerusakan', $this->searchReports($likePattern)],
            ['projects', 'Proyek Renovasi', $this->searchProjects($likePattern)],
            ['campaigns', 'Program CSR', $this->searchCampaigns($likePattern)],
            ['fraud', 'Investigasi Fraud', $this->searchDisputes($likePattern, $user)],
        ] as [$key, $label, $items]) {
            if ($items !== []) {
                $groups[] = ['key' => $key, 'label' => $label, 'items' => $items];
            }
        }

        $total = array_sum(array_map(fn (array $g): int => count($g['items']), $groups));

        return [
            'query' => $query,
            'total' => $total,
            'groups' => $groups,
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function matchingShortcuts(string $query, User $user): array
    {
        $catalog = [
            ['title' => 'Dashboard Spasial 3T', 'subtitle' => 'Peta kluster & sekolah prioritas', 'badge' => 'Menu', 'url' => route('dashboard'), 'roles' => ['*']],
            ['title' => 'Audit Fasilitas & Laporan', 'subtitle' => 'Daftar tiket kerusakan & EXIF geofence', 'badge' => 'Menu', 'url' => route('reports.index'), 'roles' => ['*']],
            ['title' => 'Buat Laporan Kerusakan', 'subtitle' => 'Formulir pelaporan kondisi sekolah', 'badge' => 'Aksi', 'url' => route('reports.create'), 'roles' => ['*']],
            ['title' => 'Matching CSR & Kampanye', 'subtitle' => 'Katalog sekolah membutuhkan pendanaan', 'badge' => 'Menu', 'url' => route('pendanaan.index'), 'roles' => ['*']],
            ['title' => 'Pencairan Anggaran & Mutasi', 'subtitle' => 'Rekap termin vendor, BAP & e-Faktur', 'badge' => 'Menu', 'url' => route('pendanaan.pencairan'), 'roles' => ['*']],
            ['title' => 'Wall of Donors & PMK-128', 'subtitle' => 'Arsip donatur CSR & sertifikat fiskal', 'badge' => 'Menu', 'url' => route('pendanaan.wall-of-donors'), 'roles' => ['*']],
            ['title' => 'Proyek Renovasi & RAB', 'subtitle' => 'Tracking milestone & direktori vendor', 'badge' => 'Menu', 'url' => route('renovasi.index'), 'roles' => ['*']],
            ['title' => 'Laporkan Dugaan Fraud', 'subtitle' => 'Formulir pengaduan penyimpangan proyek', 'badge' => 'Aksi', 'url' => route('fraud.create'), 'roles' => ['*']],
            ['title' => 'Konsol Investigasi Fraud', 'subtitle' => 'Audit trail tiket pengaduan & protokol', 'badge' => 'Audit', 'url' => route('fraud.index'), 'roles' => [UserRole::AuditorRelawan->value, UserRole::AdminDinas->value]],
            ['title' => 'Master Profil Sekolah 3T', 'subtitle' => 'Kelola data sekolah & koordinat NPSN', 'badge' => 'Admin', 'url' => route('admin.schools.index'), 'roles' => [UserRole::AdminDinas->value]],
            ['title' => 'Tata Kelola Akun & RBAC', 'subtitle' => 'Matriks peran pengguna & sesi aktivitas', 'badge' => 'Admin', 'url' => route('admin.users.index'), 'roles' => [UserRole::AdminDinas->value]],
            ['title' => 'Persetujuan Registrasi Akun', 'subtitle' => 'Verifikasi pendaftar baru EduInfra', 'badge' => 'Admin', 'url' => route('admin.registrations.index'), 'roles' => [UserRole::AdminDinas->value]],
        ];

        $needle = mb_strtolower($query);
        $canAudit = $user->canPerformFieldAudit();
        $isAdmin = ($user->is_verified ?? true) && $user->role_enum === UserRole::AdminDinas->value;

        return array_values(array_slice(array_filter(array_map(function (array $entry) use ($needle, $user, $canAudit, $isAdmin): ?array {
            $roles = $entry['roles'];
            $allowed = in_array('*', $roles, true)
                || ($isAdmin && in_array(UserRole::AdminDinas->value, $roles, true))
                || ($canAudit && in_array(UserRole::AuditorRelawan->value, $roles, true))
                || in_array($user->role_enum, $roles, true);

            if (! $allowed) {
                return null;
            }

            if ($needle !== '' && ! str_contains(mb_strtolower($entry['title'] . ' ' . $entry['subtitle']), $needle)) {
                return null;
            }

            return [
                'title' => $entry['title'],
                'subtitle' => $entry['subtitle'],
                'badge' => $entry['badge'],
                'url' => $entry['url'],
            ];
        }, $catalog)), 0, 4));
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function searchSchools(string $likePattern, User $user): array
    {
        if (! Schema::hasTable('schools')) {
            return [];
        }

        $isAdmin = ($user->is_verified ?? true) && $user->role_enum === UserRole::AdminDinas->value;

        return School::query()
            ->active()
            ->with('region:id,name')
            ->where(function ($q) use ($likePattern): void {
                $q->whereRaw('LOWER(name) LIKE ?', [$likePattern])
                    ->orWhereRaw('LOWER(COALESCE(npsn, \'\')) LIKE ?', [$likePattern])
                    ->orWhereRaw('LOWER(COALESCE(address, \'\')) LIKE ?', [$likePattern]);
            })
            ->limit(4)
            ->get(['id', 'name', 'npsn', 'educational_level', 'region_id'])
            ->map(function (School $school) use ($isAdmin): array {
                $targetUrl = $isAdmin
                    ? route('admin.schools.index', ['q' => $school->npsn ?: $school->name])
                    : route('reports.index', ['q' => $school->name]);

                return [
                    'title' => $school->name,
                    'subtitle' => ($school->npsn ? "NPSN {$school->npsn} • " : '') . ($school->region?->name ?? 'Wilayah 3T'),
                    'badge' => $school->educational_level ?: 'Sekolah',
                    'url' => $targetUrl,
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function searchReports(string $likePattern): array
    {
        if (! Schema::hasTable('damage_reports')) {
            return [];
        }

        return DamageReport::query()
            ->with('school:id,name')
            ->where(function ($q) use ($likePattern): void {
                $q->whereRaw('LOWER(ticket_num) LIKE ?', [$likePattern])
                    ->orWhereRaw('LOWER(title) LIKE ?', [$likePattern])
                    ->orWhereHas('school', fn ($sq) => $sq->whereRaw('LOWER(name) LIKE ?', [$likePattern]));
            })
            ->latest('id')
            ->limit(4)
            ->get(['id', 'ticket_num', 'title', 'status', 'school_id'])
            ->map(fn (DamageReport $report): array => [
                'title' => "{$report->ticket_num} — {$report->title}",
                'subtitle' => $report->school?->name ?? 'Sekolah 3T',
                'badge' => (string) $report->status,
                'url' => route('reports.show', $report),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function searchProjects(string $likePattern): array
    {
        if (! Schema::hasTable('repair_projects')) {
            return [];
        }

        return RepairProject::query()
            ->with('school:id,name')
            ->where(function ($q) use ($likePattern): void {
                $q->whereRaw('LOWER(project_code) LIKE ?', [$likePattern])
                    ->orWhereRaw('LOWER(title) LIKE ?', [$likePattern])
                    ->orWhereHas('school', fn ($sq) => $sq->whereRaw('LOWER(name) LIKE ?', [$likePattern]));
            })
            ->latest('id')
            ->limit(4)
            ->get(['id', 'project_code', 'title', 'status', 'school_id'])
            ->map(fn (RepairProject $project): array => [
                'title' => "{$project->project_code} — {$project->title}",
                'subtitle' => $project->school?->name ?? 'Proyek Renovasi 3T',
                'badge' => (string) ($project->status ?: 'Aktif'),
                'url' => route('renovasi.projects.show', $project->project_code),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function searchCampaigns(string $likePattern): array
    {
        if (! Schema::hasTable('aid_campaigns')) {
            return [];
        }

        return AidCampaign::query()
            ->with('repairProject.school:id,name')
            ->where(function ($q) use ($likePattern): void {
                $q->whereRaw('LOWER(title) LIKE ?', [$likePattern])
                    ->orWhereHas('repairProject.school', fn ($sq) => $sq->whereRaw('LOWER(name) LIKE ?', [$likePattern]));
            })
            ->latest('id')
            ->limit(4)
            ->get(['id', 'project_id', 'title', 'status'])
            ->map(fn (AidCampaign $campaign): array => [
                'title' => $campaign->title,
                'subtitle' => $campaign->repairProject?->school?->name ?? 'Program Pendanaan CSR',
                'badge' => (string) ($campaign->status ?: 'Open'),
                'url' => route('pendanaan.index', ['q' => $campaign->title]),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function searchDisputes(string $likePattern, User $user): array
    {
        if (! $user->canPerformFieldAudit() || ! Schema::hasTable('dispute_tickets')) {
            return [];
        }

        return DisputeTicket::query()
            ->where(function ($q) use ($likePattern): void {
                $q->whereRaw('LOWER(ticket_code) LIKE ?', [$likePattern])
                    ->orWhereRaw('LOWER(COALESCE(target_school_name, \'\')) LIKE ?', [$likePattern])
                    ->orWhereRaw('LOWER(COALESCE(target_vendor_name, \'\')) LIKE ?', [$likePattern])
                    ->orWhereRaw('LOWER(COALESCE(indication_title, \'\')) LIKE ?', [$likePattern]);
            })
            ->latest('id')
            ->limit(4)
            ->get(['id', 'ticket_code', 'indication_title', 'target_school_name', 'status'])
            ->map(fn (DisputeTicket $ticket): array => [
                'title' => "{$ticket->ticket_code} — " . ($ticket->indication_title ?: 'Tiket Investigasi'),
                'subtitle' => $ticket->target_school_name ?: 'Unit Audit Internal',
                'badge' => (string) $ticket->status,
                'url' => route('fraud.show', $ticket),
            ])
            ->all();
    }
}
