<?php

namespace App\Http\Controllers;

use App\Actions\Reports\CreateDamageReportAction;
use App\Actions\Reports\DeleteDamageReportAction;
use App\Actions\Reports\UpdateDamageReportAction;
use App\Http\Requests\Reports\StoreDamageReportRequest;
use App\Http\Requests\Reports\UpdateDamageReportRequest;
use App\Models\DamageReport;
use App\Models\FacilityCategory;
use App\Models\ReportMedia;
use App\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller DamageReport (Domain 2: PBI-04).
 * Mengatur lalu lintas HTTP untuk direktori dan formulir pelaporan kerusakan fisik.
 * Mematuhi prinsip Strict Thin Controller (AGENT_RULE.md).
 */
class DamageReportController extends Controller
{
    /**
     * Tampilkan direktori daftar tiket laporan kerusakan dengan filter & KPI.
     */
    public function index(Request $request): View
    {
        $keyword = $request->query('q');
        $status = $request->query('status');
        $severity = $request->query('severity');
        $level = $request->query('level');

        $reportsQuery = DamageReport::with(['school.region', 'category', 'reporter'])
            ->withCount([
                'media',
                'media as verified_media_count' => fn ($q) => $q->verifiedLocation(),
                'media as flagged_gps_media_count' => fn ($q) => $q->whereNotNull('exif_lat')
                    ->whereNotNull('exif_lng')
                    ->where('is_verified_location', false),
            ])
            ->latest('id');

        if ($keyword) {
            $reportsQuery->search($keyword);
        }

        if ($status && $status !== 'all') {
            $reportsQuery->where('status', $status);
        }

        if ($severity && $severity !== 'all') {
            $reportsQuery->where('severity_level', (int) $severity);
        }

        if ($level && $level !== 'all') {
            $reportsQuery->whereHas('school', fn ($q) => $q->where('educational_level', $level));
        }

        $reports = $reportsQuery->paginate(10)->withQueryString();

        $totalMedia = ReportMedia::count();
        $verifiedMedia = ReportMedia::verifiedLocation()->count();

        $kpi = [
            'total' => DamageReport::count(),
            'pending' => DamageReport::pending()->count(),
            'verified' => DamageReport::verified()->count(),
            'urgent' => DamageReport::urgent()->count(),
            'total_media' => $totalMedia,
            'verified_media' => $verifiedMedia,
            'geofence_pct' => $totalMedia > 0 ? round(($verifiedMedia / $totalMedia) * 100, 1) : null,
        ];

        return view('reports.index', compact('reports', 'kpi', 'keyword', 'status', 'severity', 'level'));
    }

    /**
     * Tampilkan formulir pelaporan kerusakan baru (Langkah 1).
     * Pencarian sekolah dilakukan dinamis ke /api/v1/schools agar seluruh 22.737+ sekolah dapat dipilih (SCRUM-43 HIGH-02).
     */
    public function create(Request $request): View
    {
        $schoolQuery = fn () => School::active()
            ->select(['id', 'npsn', 'name', 'region_id', 'educational_level', 'address', 'source'])
            ->selectRaw('ST_Y(coordinates::geometry) as latitude, ST_X(coordinates::geometry) as longitude')
            ->with(['region:id,name,code,is_3t_tier,is_3t']);

        $requestedSchoolId = old('school_id', $request->query('school_id'));

        $selectedSchool = $requestedSchoolId
            ? $schoolQuery()->where('id', (int) $requestedSchoolId)->first()
            : null;

        if (! $selectedSchool) {
            $selectedSchool = $schoolQuery()
                ->orderByRaw("CASE WHEN source = 'dapodik' THEN 0 ELSE 1 END")
                ->orderBy('name')
                ->first();
        }

        $schools = collect($selectedSchool ? [$selectedSchool] : []);
        $totalActiveSchools = School::active()->count();
        $categories = FacilityCategory::where('is_enabled', true)->orderBy('urgency_weight', 'desc')->get();

        return view('reports.create', compact('schools', 'selectedSchool', 'totalActiveSchools', 'categories'));
    }

    /**
     * Simpan laporan kerusakan baru dari formulir publik.
     */
    public function store(StoreDamageReportRequest $request, CreateDamageReportAction $action): RedirectResponse
    {
        $report = $action->execute($request->validated());

        return redirect()->route('reports.index')
            ->with('success', "Laporan kerusakan berhasil disimpan dengan nomor tiket: {$report->ticket_num}");
    }

    /**
     * Tampilkan detail tiket laporan beserta galeri foto bukti & riwayat audit lapangan.
     */
    public function show(Request $request, DamageReport $report): View|JsonResponse
    {
        $report->load([
            'school.region',
            'category',
            'reporter',
            'repairProject',
            'media' => fn ($q) => $q->latest('id'),
            'auditLogs' => fn ($q) => $q->with('auditor')->orderByDesc('inspection_date')->orderByDesc('id'),
        ]);

        if ($request->wantsJson() || ! view()->exists('reports.show')) {
            return response()->json(['success' => true, 'data' => $report]);
        }

        $categories = FacilityCategory::where('is_enabled', true)->orderByDesc('urgency_weight')->get();

        return view('reports.show', compact('report', 'categories'));
    }

    /**
     * Perbarui rincian tiket laporan yang masih berstatus pending.
     */
    public function update(
        UpdateDamageReportRequest $request,
        DamageReport $report,
        UpdateDamageReportAction $action
    ): JsonResponse|RedirectResponse {
        $updated = $action->execute($report, $request->validated());

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Laporan kerusakan berhasil diperbarui.', 'data' => $updated]);
        }

        return redirect()->route('reports.show', $updated)
            ->with('success', "Laporan {$updated->ticket_num} berhasil diperbarui.");
    }

    /**
     * Batalkan tiket laporan berstatus pending oleh pelapor asli atau Admin Dinas.
     */
    public function destroy(
        Request $request,
        DamageReport $report,
        DeleteDamageReportAction $action
    ): JsonResponse|RedirectResponse {
        abort_unless($report->isManageableBy($request->user()), 403, 'Anda tidak berwenang membatalkan tiket laporan ini.');

        $ticketNum = $action->execute($report);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => "Tiket {$ticketNum} berhasil dibatalkan."]);
        }

        return redirect()->route('reports.index')->with('success', "Tiket laporan {$ticketNum} berhasil dibatalkan.");
    }
}
