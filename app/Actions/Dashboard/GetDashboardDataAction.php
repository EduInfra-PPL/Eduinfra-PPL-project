<?php

namespace App\Actions\Dashboard;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Mengambil seluruh data real-time Dashboard Prioritas 3T dari PostgreSQL (SCRUM-44 CRIT-02):
 * - 4 KPI utama (Sekolah 3T, Kondisi Kritis, Alokasi CSR, Tiket Pending)
 * - Daftar Top 10 Sekolah Prioritas 3T dengan filter jenjang (Semua/SD/SMP/SMA)
 * - Payload spasial GeoJSON sekolah & laporan kerusakan + metadata toast dinamis.
 */
class GetDashboardDataAction
{
    public const ALLOWED_LEVELS = ['SD', 'SMP', 'SMA'];

    /**
     * @return array{
     *     activeLevel: ?string,
     *     kpi: array<string, mixed>,
     *     prioritySchools: array<int, array<string, mixed>>,
     *     mapData: array<string, mixed>,
     *     toast: array{region: string, total_points: int, critical_count: int}
     * }
     */
    public function execute(?string $level = null): array
    {
        $normalizedLevel = $this->normalizeLevel($level);

        $kpi = $this->computeKpi();
        $prioritySchools = $this->fetchPrioritySchools($normalizedLevel, 10);
        $reportFeatures = $this->fetchReportFeatures($normalizedLevel);
        $school3tFeatures = $this->fetchThreeTSchoolFeatures($normalizedLevel, 300);

        $topRegion = $prioritySchools[0]['region_name']
            ?? ($school3tFeatures[0]['properties']['region_name'] ?? 'Wilayah 3T Indonesia');

        return [
            'activeLevel' => $normalizedLevel,
            'kpi' => $kpi,
            'prioritySchools' => $prioritySchools,
            'mapData' => [
                'reports' => [
                    'type' => 'FeatureCollection',
                    'features' => $reportFeatures,
                ],
                'schools_3t' => [
                    'type' => 'FeatureCollection',
                    'features' => $school3tFeatures,
                ],
                'regions_3t_url' => url('/api/v1/regions/geojson?is_3t=1&simplify=0.01'),
                'active_level' => $normalizedLevel,
                'focused_report_id' => $prioritySchools[0]['report_id'] ?? null,
            ],
            'toast' => [
                'region' => $topRegion,
                'total_points' => count($reportFeatures) + count($school3tFeatures),
                'report_points' => count($reportFeatures),
                'critical_count' => $kpi['critical_reports'],
            ],
        ];
    }

    private function normalizeLevel(?string $level): ?string
    {
        if (! filled($level)) {
            return null;
        }

        $upper = strtoupper(trim($level));

        return in_array($upper, self::ALLOWED_LEVELS, true) ? $upper : null;
    }

    /**
     * Hitung 4 KPI utama langsung dari database PostgreSQL.
     *
     * @return array<string, mixed>
     */
    private function computeKpi(): array
    {
        $schoolStats = DB::selectOne(
            'SELECT
                (SELECT count(*) FROM schools WHERE is_active) AS total_schools,
                (SELECT count(*) FROM schools s JOIN regions r ON r.id = s.region_id WHERE s.is_active AND r.is_3t) AS schools_3t,
                (SELECT count(*) FROM regions WHERE is_3t) AS regions_3t'
        );

        $reportStats = DB::selectOne(
            "SELECT
                count(*) AS total_reports,
                count(*) FILTER (WHERE severity_level >= 4) AS critical_reports,
                count(*) FILTER (WHERE severity_level = 5) AS emergency_reports,
                count(*) FILTER (WHERE status = 'pending') AS pending_reports,
                count(*) FILTER (WHERE status IN ('verified', 'in_repair', 'resolved')) AS verified_reports,
                COALESCE(AVG(EXTRACT(EPOCH FROM (NOW() - created_at)) / 86400.0) FILTER (WHERE status = 'pending'), 0) AS avg_pending_days
             FROM damage_reports"
        );

        $csrStats = DB::selectOne(
            "SELECT
                COALESCE((SELECT SUM(amount_or_goods) FROM aid_contributions WHERE status = 'verified'), 0) AS verified_contributions,
                COALESCE((SELECT SUM(collected_amount) FROM aid_campaigns), 0) AS campaign_collected,
                (SELECT count(DISTINCT COALESCE(NULLIF(TRIM(donor_name), ''), CAST(donor_id AS TEXT))) FROM aid_contributions WHERE status = 'verified') AS unique_donors,
                (SELECT count(*) FROM repair_projects) AS total_projects,
                (SELECT count(*) FROM aid_campaigns WHERE status = 'open') AS open_campaigns"
        );

        $totalSchools = (int) ($schoolStats->total_schools ?? 0);
        $schools3t = (int) ($schoolStats->schools_3t ?? 0);
        $regions3t = (int) ($schoolStats->regions_3t ?? 0);

        $totalReports = (int) ($reportStats->total_reports ?? 0);
        $criticalReports = (int) ($reportStats->critical_reports ?? 0);
        $emergencyReports = (int) ($reportStats->emergency_reports ?? 0);
        $pendingReports = (int) ($reportStats->pending_reports ?? 0);
        $verifiedReports = (int) ($reportStats->verified_reports ?? 0);
        $avgPendingDays = round((float) ($reportStats->avg_pending_days ?? 0), 1);

        $verifiedContributions = (float) ($csrStats->verified_contributions ?? 0);
        $campaignCollected = (float) ($csrStats->campaign_collected ?? 0);
        $csrTotal = $verifiedContributions > 0 ? $verifiedContributions : $campaignCollected;
        $uniqueDonors = (int) ($csrStats->unique_donors ?? 0);
        $totalProjects = (int) ($csrStats->total_projects ?? 0);
        $openCampaigns = (int) ($csrStats->open_campaigns ?? 0);

        [$csrDisplayValue, $csrDisplayUnit] = $this->formatCompactRupiah($csrTotal);
        $verifiedPct = $totalReports > 0 ? round(($verifiedReports / $totalReports) * 100) : 0;

        return [
            'schools_3t' => $schools3t,
            'schools_3t_formatted' => number_format($schools3t, 0, ',', '.'),
            'total_schools' => $totalSchools,
            'total_schools_formatted' => number_format($totalSchools, 0, ',', '.'),
            'regions_3t' => $regions3t,
            'verified_pct' => $verifiedPct,

            'critical_reports' => $criticalReports,
            'critical_reports_formatted' => number_format($criticalReports, 0, ',', '.'),
            'emergency_reports' => $emergencyReports,
            'total_reports' => $totalReports,

            'csr_total' => $csrTotal,
            'csr_display_value' => $csrDisplayValue,
            'csr_display_unit' => $csrDisplayUnit,
            'active_projects' => $totalProjects,
            'open_campaigns' => $openCampaigns,
            'unique_donors' => $uniqueDonors,

            'pending_reports' => $pendingReports,
            'pending_reports_formatted' => number_format($pendingReports, 0, ',', '.'),
            'verified_reports' => $verifiedReports,
            'avg_pending_days' => $avgPendingDays,
        ];
    }

    /**
     * Ambil daftar Top N Sekolah Prioritas 3T berbasis laporan kerusakan aktual.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchPrioritySchools(?string $level, int $limit = 10): array
    {
        $query = DB::table('damage_reports as dr')
            ->join('schools as s', 's.id', '=', 'dr.school_id')
            ->join('regions as r', 'r.id', '=', 's.region_id')
            ->leftJoin('facility_categories as fc', 'fc.id', '=', 'dr.category_id')
            ->leftJoin('repair_projects as rp', 'rp.report_id', '=', 'dr.id')
            ->leftJoin('aid_campaigns as ac', 'ac.project_id', '=', 'rp.id')
            ->selectRaw('
                dr.id AS report_id,
                dr.ticket_num,
                dr.title AS report_title,
                dr.status AS report_status,
                dr.severity_level,
                dr.created_at AS reported_at,
                s.id AS school_id,
                s.npsn,
                s.name AS school_name,
                s.educational_level,
                s.address,
                ST_Y(s.coordinates::geometry) AS lat,
                ST_X(s.coordinates::geometry) AS lng,
                r.name AS region_name,
                r.is_3t,
                r.is_3t_tier,
                fc.name AS category_name,
                COALESCE(fc.urgency_weight, dr.severity_level) AS urgency_weight,
                rp.id AS project_id,
                rp.project_code,
                rp.budget_allocated,
                ac.id AS campaign_id,
                ac.target_amount,
                ac.collected_amount,
                (SELECT COALESCE(SUM(ce.total_price), 0) FROM cost_estimates ce WHERE ce.project_id = rp.id) AS rab_total,
                (SELECT rm.is_verified_location FROM report_media rm WHERE rm.report_id = dr.id ORDER BY rm.is_verified_location DESC, rm.distance_meters ASC NULLS LAST LIMIT 1) AS gps_verified,
                (SELECT rm.distance_meters FROM report_media rm WHERE rm.report_id = dr.id ORDER BY rm.is_verified_location DESC, rm.distance_meters ASC NULLS LAST LIMIT 1) AS gps_distance_m
            ')
            ->where('s.is_active', true)
            ->whereNotIn('dr.status', ['rejected']);

        if ($level !== null) {
            $query->where('s.educational_level', $level);
        }

        $rows = $query
            ->orderByDesc('r.is_3t')
            ->orderByDesc('r.is_3t_tier')
            ->orderByDesc('dr.severity_level')
            ->orderByDesc('urgency_weight')
            ->orderByDesc('dr.created_at')
            ->limit($limit)
            ->get();

        return $rows->map(fn (object $row): array => $this->transformPriorityRow($row))->all();
    }

    /**
     * GeoJSON seluruh titik laporan kerusakan aktif untuk peta spasial, heatmap, dan geofence 250m.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchReportFeatures(?string $level): array
    {
        $query = DB::table('damage_reports as dr')
            ->join('schools as s', 's.id', '=', 'dr.school_id')
            ->join('regions as r', 'r.id', '=', 's.region_id')
            ->leftJoin('facility_categories as fc', 'fc.id', '=', 'dr.category_id')
            ->leftJoin('repair_projects as rp', 'rp.report_id', '=', 'dr.id')
            ->leftJoin('aid_campaigns as ac', 'ac.project_id', '=', 'rp.id')
            ->selectRaw('
                dr.id AS report_id,
                dr.ticket_num,
                dr.title AS report_title,
                dr.status AS report_status,
                dr.severity_level,
                s.id AS school_id,
                s.npsn,
                s.name AS school_name,
                s.educational_level,
                s.address,
                ST_Y(s.coordinates::geometry) AS lat,
                ST_X(s.coordinates::geometry) AS lng,
                r.name AS region_name,
                r.is_3t,
                r.is_3t_tier,
                fc.name AS category_name,
                COALESCE(fc.urgency_weight, dr.severity_level) AS urgency_weight,
                rp.id AS project_id,
                rp.project_code,
                rp.budget_allocated,
                ac.id AS campaign_id,
                ac.target_amount,
                ac.collected_amount,
                (SELECT COALESCE(SUM(ce.total_price), 0) FROM cost_estimates ce WHERE ce.project_id = rp.id) AS rab_total,
                (SELECT rm.is_verified_location FROM report_media rm WHERE rm.report_id = dr.id ORDER BY rm.is_verified_location DESC, rm.distance_meters ASC NULLS LAST LIMIT 1) AS gps_verified,
                (SELECT rm.distance_meters FROM report_media rm WHERE rm.report_id = dr.id ORDER BY rm.is_verified_location DESC, rm.distance_meters ASC NULLS LAST LIMIT 1) AS gps_distance_m
            ')
            ->where('s.is_active', true)
            ->whereNotNull('s.coordinates');

        if ($level !== null) {
            $query->where('s.educational_level', $level);
        }

        return $query
            ->orderByDesc('dr.severity_level')
            ->orderByDesc('dr.id')
            ->limit(250)
            ->get()
            ->filter(fn (object $r) => $r->lat !== null && $r->lng !== null)
            ->map(function (object $row): array {
                $item = $this->transformPriorityRow($row);

                return [
                    'type' => 'Feature',
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [(float) $row->lng, (float) $row->lat],
                    ],
                    'properties' => $item,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * GeoJSON sekolah aktif di wilayah 3T sebagai latar sebaran kluster peta.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchThreeTSchoolFeatures(?string $level, int $limit = 300): array
    {
        $query = DB::table('schools as s')
            ->join('regions as r', 'r.id', '=', 's.region_id')
            ->selectRaw('
                s.id AS school_id,
                s.npsn,
                s.name AS school_name,
                s.educational_level,
                s.address,
                ST_Y(s.coordinates::geometry) AS lat,
                ST_X(s.coordinates::geometry) AS lng,
                r.name AS region_name,
                r.is_3t,
                r.is_3t_tier
            ')
            ->where('s.is_active', true)
            ->where('r.is_3t', true)
            ->whereNotNull('s.coordinates');

        if ($level !== null) {
            $query->where('s.educational_level', $level);
        }

        return $query
            ->orderByDesc('r.is_3t_tier')
            ->orderBy('s.id')
            ->limit($limit)
            ->get()
            ->filter(fn (object $r) => $r->lat !== null && $r->lng !== null)
            ->map(fn (object $row): array => [
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float) $row->lng, (float) $row->lat],
                ],
                'properties' => [
                    'school_id' => (int) $row->school_id,
                    'npsn' => $row->npsn ?? '-',
                    'school_name' => $row->school_name,
                    'educational_level' => $row->educational_level,
                    'region_name' => $row->region_name,
                    'is_3t' => (bool) $row->is_3t,
                    'is_3t_tier' => (int) $row->is_3t_tier,
                ],
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function transformPriorityRow(object $row): array
    {
        $severity = (int) ($row->severity_level ?? 1);
        $weight = (int) ($row->urgency_weight ?? $severity);
        $urgencyScore = round(min(5.0, max(1.0, ($severity * 0.7) + ($weight * 0.3))), 1);
        $scorePct = (int) round(($urgencyScore / 5.0) * 100);

        $rabTotal = (float) ($row->rab_total ?? 0);
        $budgetAllocated = (float) ($row->budget_allocated ?? 0);
        $targetAmount = (float) ($row->target_amount ?? 0);
        $collectedAmount = (float) ($row->collected_amount ?? 0);
        $estimatedCost = $rabTotal > 0 ? $rabTotal : ($budgetAllocated > 0 ? $budgetAllocated : $targetAmount);

        $campaignPct = $targetAmount > 0
            ? (int) min(100, round(($collectedAmount / $targetAmount) * 100))
            : null;

        $is3t = (bool) ($row->is_3t ?? false);
        $tier = (int) ($row->is_3t_tier ?? 0);
        $tierLabel = $is3t
            ? ($tier > 0 ? "WILAYAH 3T TIER-{$tier}" : 'WILAYAH PRIORITAS 3T')
            : 'WILAYAH REGULER';

        $severityLabel = match (true) {
            $severity >= 5 => 'Rusak Kritis',
            $severity === 4 => 'Rusak Berat',
            $severity === 3 => 'Rusak Sedang',
            default => 'Rusak Ringan',
        };

        $reportId = (int) $row->report_id;

        return [
            'report_id' => $reportId,
            'ticket_num' => $row->ticket_num,
            'report_title' => $row->report_title,
            'report_status' => $row->report_status,
            'reported_at_human' => isset($row->reported_at) && $row->reported_at
                ? Carbon::parse($row->reported_at)->diffForHumans()
                : '-',
            'severity_level' => $severity,
            'severity_label' => $severityLabel,
            'urgency_score' => number_format($urgencyScore, 1),
            'urgency_score_num' => $urgencyScore,
            'score_pct' => $scorePct,
            'school_id' => (int) $row->school_id,
            'npsn' => $row->npsn ?: '-',
            'school_name' => $row->school_name,
            'educational_level' => $row->educational_level,
            'address' => $row->address ?: ($row->region_name ?? '-'),
            'lat' => $row->lat !== null ? round((float) $row->lat, 6) : null,
            'lng' => $row->lng !== null ? round((float) $row->lng, 6) : null,
            'region_name' => $row->region_name ?? 'Wilayah 3T',
            'is_3t' => $is3t,
            'is_3t_tier' => $tier,
            'tier_label' => $tierLabel,
            'category_name' => $row->category_name ?? 'Sarpras Umum',
            'gps_verified' => (bool) ($row->gps_verified ?? false),
            'gps_distance_m' => $row->gps_distance_m !== null ? round((float) $row->gps_distance_m, 1) : null,
            'estimated_cost' => $estimatedCost,
            'estimated_cost_formatted' => $estimatedCost > 0
                ? 'Rp '.number_format($estimatedCost, 0, ',', '.')
                : 'Menunggu RAB',
            'estimated_cost_short' => $this->formatShortRupiah($estimatedCost),
            'project_code' => $row->project_code,
            'campaign_id' => $row->campaign_id ? (int) $row->campaign_id : null,
            'campaign_progress_pct' => $campaignPct,
            'audit_url' => route('reports.show', ['report' => $reportId]),
            'csr_url' => route('pendanaan.index'),
        ];
    }

    /**
     * Format nominal untuk KPI card: [nilai, satuan].
     *
     * @return array{0: string, 1: string}
     */
    private function formatCompactRupiah(float $amount): array
    {
        if ($amount >= 1_000_000_000) {
            return ['Rp '.number_format($amount / 1_000_000_000, 1, '.', ','), 'Miliar'];
        }
        if ($amount >= 1_000_000) {
            return ['Rp '.number_format($amount / 1_000_000, 1, '.', ','), 'Juta'];
        }

        return ['Rp '.number_format($amount, 0, ',', '.'), 'Rupiah'];
    }

    private function formatShortRupiah(float $amount): string
    {
        if ($amount <= 0) {
            return 'Menunggu RAB';
        }
        if ($amount >= 1_000_000_000) {
            return 'Rp '.number_format($amount / 1_000_000_000, 1, ',', '.').' M';
        }
        if ($amount >= 1_000_000) {
            return 'Rp '.number_format($amount / 1_000_000, 0, ',', '.').' Jt';
        }

        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
